<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\Validation\RecordChecker;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\DeclaredEffect;
use App\Processes\ProcessApproval;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessValidator;
use Illuminate\Auth\Access\AuthorizationException;
use Throwable;

/**
 * Probelauf einer Regel (B-142 P2.2, RULES.md §10.1, ARCHITECTURE Nr. 79): Die Fassung aus dem Editor läuft mit einem
 * Datensatz, den die Person sieht, in RecordWriter::trial() – alle Phasen, auch die übrigen Regeln der Kette, und am Ende
 * zurückgerollt; Mitteilungen gehen nicht hinaus, `rule_runs` bekommt nichts. Das Ergebnis ist die Spur in Worten
 * (RuleTrace), ohne Werte von Datensätzen.
 *
 * - „angelegt“: eine Kopie des Datensatzes (beschreibbare Felder) wird angelegt
 * - „geändert“: die angegebenen Felder werden geändert
 * - „gelöscht“: der Datensatz geht in den Papierkorb
 *
 * Weil die Fassung noch nicht freigegeben ist, läuft sie nur für eine Person mit *Prozesse: verwalten*, die die
 * deklarierten Rechte selbst hat – dieselbe Prüfung wie beim Freigeben (ProcessApproval::missingRights()).
 */
final class RuleTrial
{
    public function __construct(
        private readonly ProcessValidator $validator,
        private readonly ProcessApproval $approval,
        private readonly CustomTableLookup $lookup,
        private readonly RecordChecker $checker,
    ) {}

    /**
     * @param  array<string, mixed>  $document  Fassung aus dem Editor
     * @param  array<string, mixed>  $changes  Feld => neuer Wert (nur „geändert“)
     * @return list<array{depth: int, text: string, tone: string}>
     *
     * @throws BusinessRuleException ungültige Fassung, unbekannter Datensatz
     * @throws AuthorizationException ohne die Rechte zum Freigeben
     */
    public function run(ProcessDefinition $definition, array $document, User $user, string $event, int|string|null $recordId, array $changes = []): array
    {
        $appId = (int) $definition->app_id;
        $validation = $this->validator->validate($document, $appId);

        if (! $validation->ok()) {
            throw new BusinessRuleException(__('rules.ui.trial.invalid', ['message' => $validation->errors[0]['path'].': '.$validation->errors[0]['message']]), 'rules.trial_invalid');
        }

        $missing = $this->approval->missingRights($user, DeclaredEffect::fromArray((array) ($document['effect'] ?? [])), $appId);

        if (! ProcessPermissions::canManage($user, $appId) || $missing !== []) {
            throw new AuthorizationException(__('rules.ui.trial.rights', ['rights' => implode(', ', $missing) ?: '–']));
        }

        $table = $this->lookup->byName((string) ($document['trigger']['table'] ?? ''))?->loadMissing('fields')
            ?? throw new BusinessRuleException(__('commands.errors.unknown_table', ['table' => (string) ($document['trigger']['table'] ?? '')]), 'commands.unknown_table');

        if (! in_array($event, (array) ($document['trigger']['events'] ?? []), true)) {
            throw new BusinessRuleException(__('rules.ui.trial.event'), 'rules.trial_event');
        }

        // Lesestelle scope person (read-sites.json): nur ein Datensatz, den die Person sieht.
        $record = $recordId === null ? null : DynamicRecord::forTable($table)->newQuery()->find($recordId);

        if (! $record instanceof DynamicRecord) {
            throw new BusinessRuleException(__('commands.errors.record_not_found', ['table' => $table->label]), 'commands.record_not_found');
        }

        $registry = app(RuleRegistry::class);
        $trace = app(RuleTrace::class);
        $registry->trying($definition, (int) $table->id, $document);
        $trace->start();

        try {
            app(RecordWriter::class)->trial(fn () => $this->write($table, $record, $event, $changes), WriteOptions::ui());
        } catch (Throwable $e) {
            if (! $e instanceof BusinessRuleException || ! str_starts_with($e->errorCode, 'rules.')) {
                $trace->add(0, $e instanceof BusinessRuleException ? $e->getMessage() : __('rules.ui.trial.error'), 'danger');
            }

            if (! $e instanceof BusinessRuleException) {
                report($e);
            }
        } finally {
            $lines = $trace->stop();
            $registry->flush();
        }

        return $lines !== [] ? $lines : [['depth' => 0, 'text' => __('rules.ui.trial.nothing'), 'tone' => 'info']];
    }

    /** @param  array<string, mixed>  $changes */
    private function write(CustomTable $table, DynamicRecord $record, string $event, array $changes): void
    {
        $writer = app(RecordWriter::class);

        // Knopf (B-142 P2.4): die Fassung im Editor für diesen Datensatz, ohne Speichern.
        if ($event === RuleFormat::MANUAL) {
            $rule = collect(app(RuleRegistry::class)->forTable((int) $table->id, RuleFormat::AFTER))->first(static fn (array $rule): bool => $rule['trial']);

            if ($rule !== null) {
                app(RuleEngine::class)->button($record, $table, $rule, 'rule:trial');
            }

            return;
        }

        if ($event === RuleFormat::CREATED) {
            $values = [];

            foreach ($this->checker->fields($table) as $field) {
                /** @var CustomField $field */
                $values[$field->name] = $record->getAttribute($field->name);
            }

            $writer->create($table, $values, WriteOptions::ui());

            return;
        }

        if ($event === RuleFormat::DELETED) {
            $writer->delete($record, WriteOptions::ui());

            return;
        }

        $writer->update($record, $changes, WriteOptions::ui());
    }
}
