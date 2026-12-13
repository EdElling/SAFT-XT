<?php

declare(strict_types=1);

namespace App\Commands\Documents;

use App\Commands\Card;
use App\Commands\Command;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\DataLevel;
use App\Commands\Effect;
use App\Commands\Messages\MailFailures;
use App\Commands\TrialMode;
use App\Commands\UndoMode;
use App\Documents\DocumentGenerator;
use App\Documents\DocumentMailer;
use App\Documents\Templates\RenderedDocument;
use App\DynamicData\DataAccess;
use App\DynamicData\Write\WriteContext;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;
use App\Models\DocumentTemplate;
use App\Models\DynamicRecord;
use App\Processes\ProcessBudget;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * `document.generate` (PROCESSES.md §5.2, §8.2, §8.3; B-142 P1b.2): ein Dokument aus einer Vorlage der App für einen
 * Datensatz ihrer Grundtabelle, auf Wunsch abgelegt im Dateifeld der Vorlage (wie „Dokument erstellen“, B-124 D1c).
 * Die Vorlage heisst wie in der App (Name je App eindeutig).
 *
 * Versand (`send`, B-142 P4.1, Nr. 91): das Dokument als Anhang an die Adresse der Vorlage, mit Betreff und Text der
 * Vorlage, erst nach dem Commit und im Verlauf des Datensatzes (DocumentMailer). Fehlt die Adresse für den Datensatz,
 * scheitert der Treffer (commands.mail_no_address); scheitert der Versand nach dem Commit, meldet es MailFailures. Mit
 * `send` ist der Befehl heikel (CommandRisk) und zählt je Adresse gegen die Grenze „E-Mails“.
 *
 * Akteur Person: Recht *Dokumente: erzeugen*, Leserecht, für die Ablage das Recht zu bearbeiten und für den Versand
 * *Dokumente: versenden*. Akteur deklarierte Wirkung: `document.generate`, für die Ablage `record.update` und für den
 * Versand `document.send` auf der Grundtabelle; gerendert ohne Person und ohne
 * Zeilenrechte (was die Vorlage erreichen kann, hat die freigebende Person lesen dürfen, ProcessApproval).
 *
 * Die Ablage ist eine Änderung des Datensatzes mit der Kennung des Aufrufers: Die Rücknahme löst sie (Nr. 50); das
 * Dokument selbst bleibt, wo es schon ist (Sammeldatei, Download). Probelauf: beschreiben. Eine Sammelstelle im Kontext
 * ($context->collect, Block mit `collect`) bekommt Dateiname und Inhalt.
 */
final readonly class DocumentGenerate implements Command
{
    public const string KEY = 'document.generate';

    /** Eintrag der deklarierten Wirkung für den Versand (kein eigener Befehl). */
    public const string SEND = 'document.send';

    public function __construct(private DocumentGenerator $generator, private DocumentMailer $mailer) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('commands.document.generate.label');
    }

    public function describe(array $input): string
    {
        return __('commands.document.generate.describe', ['template' => (string) $input['template']]);
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['template', 'id'], 'additionalProperties' => false,
            'properties' => [
                'template' => ['type' => 'string', 'minLength' => 1, 'description' => 'Name der Dokumentvorlage in der App'],
                'id' => ['type' => ['integer', 'string'], 'description' => 'Schlüssel des Datensatzes der Grundtabelle'],
                'store' => ['type' => 'boolean', 'default' => false, 'description' => 'im Dateifeld der Vorlage ablegen'],
                'send' => ['type' => 'boolean', 'default' => false, 'description' => 'an die Adresse der Vorlage versenden'],
            ],
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['template', 'table', 'id', 'name', 'stored'], 'additionalProperties' => false,
            'properties' => [
                'template' => ['type' => 'string', 'x-data-level' => 0],
                'table' => ['type' => 'string', 'x-data-level' => 0],
                'id' => ['type' => ['integer', 'string'], 'x-data-level' => 3],
                'name' => ['type' => 'string', 'x-data-level' => 3, 'description' => 'Dateiname des Dokuments (kann Werte enthalten)'],
                'stored' => ['type' => 'boolean', 'x-data-level' => 1, 'description' => 'im Dateifeld abgelegt'],
                'sent' => ['type' => 'integer', 'x-data-level' => 1, 'description' => 'Anzahl Adressen, an die das Dokument geht (0 ohne Versand und im Probelauf)'],
            ],
        ];
    }

    public function effect(): Effect
    {
        return Effect::Write;
    }

    public function trial(): TrialMode
    {
        return TrialMode::Describe;
    }

    public function undo(): UndoMode
    {
        return UndoMode::ChangeSet;
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function authorize(array $input, CommandContext $context): void
    {
        $template = $this->template($input, $context);
        $table = $this->table($template);
        $store = (bool) ($input['store'] ?? false);
        $send = (bool) ($input['send'] ?? false);

        if ($context->effect === null) {
            if (! $this->generator->templatesFor($table, $context->user)->contains('id', $template->id)) {
                throw new AuthorizationException(__('documents.generate.not_allowed'));
            }

            if ($store && ! DataAccess::allows($context->user, $table, 'update')) {
                throw new AuthorizationException(__('documents.generate.store_not_allowed'));
            }

            if ($send && ! DocumentMailer::canSend($context->user, $template)) {
                throw new AuthorizationException(__('documents.mail.not_allowed'));
            }

            return;
        }

        foreach ([self::KEY, ...($store ? ['record.update'] : []), ...($send ? [self::SEND] : [])] as $command) {
            if (! $context->effect->covers($command, $table->name)) {
                throw new AuthorizationException(__('commands.errors.not_declared', ['command' => $command, 'table' => $table->label]));
            }
        }

        if ($table->app_id !== $context->appId || ! $table->is_active) {
            throw new AuthorizationException(__('commands.errors.foreign_table', ['table' => $table->label]));
        }
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $template = $this->template($input, $context);
        $table = $this->table($template);
        $record = $this->record($table, $input['id'], $context);
        $store = (bool) ($input['store'] ?? false);
        $mail = ($input['send'] ?? false) ? $this->mail($template, $record, $context) : null;

        if ($context->trial) {
            return new CommandResult(['template' => $template->name, 'table' => $table->name, 'id' => $record->getKey(), 'name' => '', 'stored' => false, 'sent' => 0], self::card($table, $record));
        }

        if ($store) {
            $context->budget?->charge(ProcessBudget::RECORDS);
        }

        if ($mail !== null) {
            $context->budget?->charge(ProcessBudget::MAILS, count($mail['to']));
        }

        $result = $this->generator->generate($template, $record, $context->user, $store, DocumentTemplate::FORMAT_PDF, $context->writeOptions(), $context->declared());
        $name = $result['file']->name ?? $result['document']->fileName;

        if ($context->collect !== null) {
            ($context->collect)($name, $result['document']->content());
        }

        if ($mail !== null) {
            $this->send($template, $record, $context, $result, $name, $mail);
        }

        return new CommandResult(['template' => $template->name, 'table' => $table->name, 'id' => $record->getKey(), 'name' => $name, 'stored' => $result['file'] !== null, 'sent' => count($mail['to'] ?? [])], self::card($table, $record));
    }

    /**
     * Adressen, Betreff und Text aus der Vorlage für den Datensatz; ohne gültige Adresse scheitert der Treffer.
     *
     * @return array{to: list<string>, invalid: list<string>, subject: string, body: string, reply_to: ?string}
     *
     * @throws BusinessRuleException mit Code commands.mail_no_address
     */
    private function mail(DocumentTemplate $template, DynamicRecord $record, CommandContext $context): array
    {
        $mail = $this->mailer->compose($template, $record, $context->user);

        if ($mail === null || $mail['to'] === [] || $mail['invalid'] !== []) {
            throw new BusinessRuleException(__('documents.mail.no_address', ['value' => implode(', ', $mail['invalid'] ?? [])]), 'commands.mail_no_address');
        }

        return $mail;
    }

    /**
     * Versand nach dem Commit des Treffers (Nr. 91); ein Fehlschlag rollt nichts zurück.
     *
     * @param  array{document: RenderedDocument, sha256: string, file: mixed}  $result
     * @param  array{to: list<string>, invalid: list<string>, subject: string, body: string, reply_to: ?string}  $mail
     */
    private function send(DocumentTemplate $template, DynamicRecord $record, CommandContext $context, array $result, string $name, array $mail): void
    {
        $mailer = $this->mailer;
        $user = $context->user;
        $declared = $context->declared();
        $failures = MailFailures::for($context);

        WriteContext::afterCommit(static function () use ($mailer, $template, $record, $user, $result, $name, $mail, $declared, $failures): void {
            try {
                $mailer->send($template, $record, $user, $result['document'], $name, $result['sha256'], $mail, declared: $declared);
            } catch (\Throwable $exception) {
                report($exception);
                $failures->report(count($mail['to']));
            }
        });
    }

    /**
     * Aktive Vorlage der App per Name.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws BusinessRuleException mit Code commands.unknown_template
     */
    private function template(array $input, CommandContext $context): DocumentTemplate
    {
        $template = DocumentTemplate::query()->with('customTable')->where('app_id', $context->appId)->where('name', (string) $input['template'])->where('is_active', true)->first();

        return $template ?? throw new BusinessRuleException(__('commands.errors.unknown_template', ['template' => (string) $input['template']]), 'commands.unknown_template');
    }

    private function table(DocumentTemplate $template): CustomTable
    {
        return ($template->customTable ?? CustomTable::query()->findOrFail($template->custom_table_id))->loadMissing('fields');
    }

    /**
     * Datensatz der Grundtabelle: für die Person nur ein sichtbarer, für die deklarierte Wirkung jeder.
     *
     * @throws BusinessRuleException mit Code commands.record_not_found
     */
    private function record(CustomTable $table, int|string $id, CommandContext $context): DynamicRecord
    {
        $model = DynamicRecord::forTable($table);
        $query = $context->declared() ? $model->newQuery()->withoutRowAccess() : $model->newQuery();
        $found = ($model->getKeyType() === 'int' && ! (is_int($id) || ctype_digit($id))) ? null : $query->find($id);

        return $found instanceof DynamicRecord ? $found : throw new BusinessRuleException(__('commands.errors.record_not_found', ['table' => $table->label]), 'commands.record_not_found');
    }

    private static function card(CustomTable $table, DynamicRecord $record): Card
    {
        return Card::record(__('commands.cards.record', ['table' => $table->label]), $table->name, $record->getKey());
    }
}
