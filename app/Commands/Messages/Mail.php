<?php

declare(strict_types=1);

namespace App\Commands\Messages;

use App\Apps\AppPermissions;
use App\Commands\Command;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\DataLevel;
use App\Commands\Effect;
use App\Commands\TrialMode;
use App\Commands\UndoMode;
use App\Documents\LetterheadResolver;
use App\Documents\Templates\TemplateRenderer;
use App\DynamicData\Write\WriteContext;
use App\Exceptions\BusinessRuleException;
use App\Mail\ProcessMail;
use App\Models\Role;
use App\Models\User;
use App\Processes\ProcessBudget;
use App\Processes\ProcessFiles;
use App\Processes\RecipientSight;
use App\Support\AppLocale;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Mail as Mailer;

/**
 * `mail` (B-142 P4.1, PROCESSES.md §5.2, ARCHITECTURE Nr. 91): E-Mail nach aussen an die startende Person, eine Rolle der
 * App, Personen per ID und bzw. oder Adressen. Je Empfängerin eine E-Mail in ihrer Sprache (Personen nach ihrer
 * Einstellung, Adressen in der Vorgabesprache der Installation); reiner Text, Absender aus den Einstellungen, Name aus
 * dem Briefpapier der App.
 *
 * Wirkung nach aussen: versandt erst nach dem Commit (WriteContext::afterCommit()), im Probelauf gar nicht (`describe`),
 * nicht zurücknehmbar und darum heikel (CommandRisk). Zählt je Adresse gegen die Grenze „E-Mails“ einer Instanz.
 * Scheitert der Versand nach dem Commit, stehen die Datensätze schon: MailFailures meldet es, nichts wird wiederholt.
 *
 * Anhänge (`attach`, B-142 P4.2, Nr. 92): Ergebnisse von Auswertungen aus dem Ordner der laufenden Instanz, nur in Läufen
 * und Prozessen; zusammen höchstens commands.mail_attach_max_mb.
 *
 * Akteur Person: App-Recht *E-Mails: versenden* (mail.send). Akteur deklarierte Wirkung: Eintrag `mail`; das Recht hat
 * die freigebende Person (ProcessApproval).
 */
final readonly class Mail implements Command
{
    public const string KEY = 'mail';

    public const string PERMISSION = 'mail.send';

    public function __construct(private LetterheadResolver $letterheads, private RecipientSight $sight) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('commands.mail.label');
    }

    public function describe(array $input): string
    {
        return __('commands.mail.describe', ['subject' => self::text($input['subject'], App::getLocale())]);
    }

    public function inputSchema(): array
    {
        $text = ['type' => ['string', 'object'], 'description' => 'Text oder Sprache => Text'];

        return [
            'type' => 'object', 'required' => ['to', 'subject'], 'additionalProperties' => false,
            'properties' => [
                'to' => [
                    'type' => 'object', 'additionalProperties' => false,
                    'properties' => [
                        'starter' => ['type' => 'boolean', 'description' => 'die Person, die gestartet hat'],
                        'role' => ['type' => 'string', 'description' => 'Name einer Rolle der App'],
                        'users' => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'Personen per ID'],
                        'addresses' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'E-Mail-Adressen'],
                    ],
                ],
                'subject' => $text,
                'text' => $text,
                'reply_to' => ['type' => 'string', 'description' => 'Antwortadresse'],
                'attach' => [
                    'type' => 'array', 'maxItems' => 10, 'description' => 'Anhänge: Ergebnisse von Auswertungen im Ordner der laufenden Instanz',
                    'items' => [
                        'type' => 'object', 'required' => ['process_file'], 'additionalProperties' => false,
                        'properties' => [
                            'process_file' => ['type' => 'string', 'description' => 'reports/…'],
                            'name' => ['type' => 'string', 'maxLength' => 255, 'description' => 'Dateiname im Anhang'],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['recipients', 'sent'], 'additionalProperties' => false,
            'properties' => [
                'recipients' => ['type' => 'integer', 'x-data-level' => 1, 'description' => 'Anzahl Adressen'],
                'withheld' => ['type' => 'integer', 'x-data-level' => 1, 'description' => 'Anzahl Personen ohne Sicht auf den Datensatz, denen nichts zuging; fehlt bei 0'],
                'sent' => ['type' => 'boolean', 'x-data-level' => 0, 'description' => 'false im Probelauf'],
            ],
        ];
    }

    public function effect(): Effect
    {
        return Effect::External;
    }

    public function trial(): TrialMode
    {
        return TrialMode::Describe;
    }

    public function undo(): UndoMode
    {
        return UndoMode::None;
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function authorize(array $input, CommandContext $context): void
    {
        $allowed = $context->effect !== null
            ? $context->effect->covers(self::KEY, null)
            : $context->user !== null && AppPermissions::can($context->user, self::PERMISSION, $context->appId);

        if (! $allowed) {
            throw new AuthorizationException(__('commands.errors.not_declared', ['command' => self::KEY, 'table' => '–']));
        }
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        [$recipients, $withheld] = $this->recipients((array) $input['to'], $context);
        $left = $withheld > 0 ? ['withheld' => $withheld] : [];
        $replyTo = $this->replyTo($input['reply_to'] ?? null);
        $attachments = self::attachments((array) ($input['attach'] ?? []), $context);

        // Niemand mit Sicht auf den Datensatz (B-291) oder kein Empfänger mehr (B-307): nichts zu versenden, aber kein Fehler –
        // er hielte in einer Regel das Speichern auf.
        if ($context->trial || $recipients === []) {
            return new CommandResult(['recipients' => count($recipients), 'sent' => false, ...$left]);
        }

        $context->budget?->charge(ProcessBudget::MAILS, count($recipients));
        $sender = (string) ($this->letterheads->for($context->appId)->sender['firma'] ?? '');
        $subject = $input['subject'];
        $text = $input['text'] ?? '';
        $failures = MailFailures::for($context);

        WriteContext::afterCommit(static function () use ($recipients, $subject, $text, $sender, $replyTo, $failures, $attachments): void {
            $failed = 0;

            foreach ($recipients as $address => $locale) {
                try {
                    Mailer::to($address)->send(new ProcessMail(self::text($subject, $locale), self::text($text, $locale), $sender !== '' ? $sender : null, $replyTo, $attachments));
                } catch (\Throwable $exception) {
                    report($exception);
                    $failed++;
                }
            }

            $failures->report($failed);
        });

        return new CommandResult(['recipients' => count($recipients), 'sent' => true, ...$left]);
    }

    /**
     * Adresse => Sprache, dazu die Zahl der Personen ohne Sicht auf den Datensatz (B-291). Personen nur aktive mit
     * Adresse; Adressen müssen gültig sein. Bleibt niemand, ist das ein Fehler nur bei direkten Aufrufen und bei einem Lauf
     * oder Prozess, der allein eine (leere) Adresse nennt (B-307, Nr. 115).
     *
     * @param  array<string, mixed>  $to
     * @return array{0: array<string, string>, 1: int}
     *
     * @throws BusinessRuleException mit Code commands.unknown_role bzw. commands.mail_no_address
     */
    private function recipients(array $to, CommandContext $context): array
    {
        $users = [];

        if (($to['starter'] ?? false) && $context->user !== null) {
            $users[$context->user->id] = $context->user;
        }

        if (isset($to['role'])) {
            $role = Role::query()->where('name', $to['role'])->where(fn ($q) => $q->where('app_id', $context->appId)->orWhereNull('app_id'))->first()
                ?? throw new BusinessRuleException(__('commands.errors.unknown_role', ['role' => $to['role']]), 'commands.unknown_role');

            foreach (User::role($role)->get() as $user) {
                $users[$user->id] = $user;
            }
        }

        foreach (User::query()->whereIn('id', array_map('intval', (array) ($to['users'] ?? [])))->get() as $user) {
            $users[$user->id] = $user;
        }

        $users = array_filter($users, static fn (User $user): bool => $user->is_active && filled($user->email));
        $seeing = $this->sight->keep($users, $context->about);
        $withheld = count($users) - count($seeing);
        $found = [];

        foreach ($seeing as $user) {
            $found[(string) $user->email] = AppLocale::forUser($user);
        }

        [$valid, $invalid] = TemplateRenderer::addresses(implode(',', array_map('strval', (array) ($to['addresses'] ?? []))));

        if ($invalid !== []) {
            throw new BusinessRuleException(__('commands.errors.mail_invalid_address', ['value' => implode(', ', $invalid)]), 'commands.mail_no_address');
        }

        foreach ($valid as $address) {
            $found[$address] ??= AppLocale::default();
        }

        if ($found === [] && $withheld === 0 && ! self::mayBeEmpty($to, $context)) {
            throw new BusinessRuleException(__('commands.errors.mail_no_address'), 'commands.mail_no_address');
        }

        return [$found, $withheld];
    }

    /**
     * Darf die E-Mail ohne Empfänger entfallen (B-307, Nr. 115)? In Regeln immer, in Läufen und Prozessen, wenn sie an
     * Personen geht.
     *
     * @param  array<string, mixed>  $to
     */
    private static function mayBeEmpty(array $to, CommandContext $context): bool
    {
        return $context->origin === CommandContext::ORIGIN_RULE
            || (! $context->direct() && array_intersect_key($to, ['starter' => true, 'role' => true, 'users' => true]) !== []);
    }

    /**
     * Anhänge aus dem Ordner der laufenden Instanz (B-142 P4.2, Nr. 92): nur Ergebnisse von Auswertungen; zusammen höchstens
     * commands.mail_attach_max_mb, sonst scheitert der Schritt, bevor etwas versandt wird.
     *
     * @param  array<mixed>  $attach
     * @return list<array{path: string, name: string, mime: string}> Pfade auf der Platte „local“
     *
     * @throws BusinessRuleException mit Code commands.file_not_found bzw. commands.mail_attachment_too_large
     */
    private static function attachments(array $attach, CommandContext $context): array
    {
        $found = [];
        $bytes = 0;

        foreach ($attach as $entry) {
            $entry = (array) $entry;
            $path = ProcessFiles::inFolder($context->folder, (string) ($entry['process_file'] ?? ''))
                ?? throw new BusinessRuleException(__('commands.errors.file_not_found'), 'commands.file_not_found');
            $bytes += (int) ProcessFiles::disk()->size($path);
            $name = trim((string) ($entry['name'] ?? '')) !== '' ? (string) $entry['name'] : basename($path);
            $found[] = ['path' => $path, 'name' => $name, 'mime' => str_ends_with($path, '.csv') ? 'text/csv' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
        }

        $max = (int) config('commands.mail_attach_max_mb', 10);

        if ($max > 0 && $bytes > $max * 1024 * 1024) {
            throw new BusinessRuleException(__('commands.errors.mail_attachment_too_large', ['max' => $max]), 'commands.mail_attachment_too_large');
        }

        return $found;
    }

    /** @throws BusinessRuleException ungültige Antwortadresse */
    private function replyTo(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        [$valid, $invalid] = TemplateRenderer::addresses($value);

        if ($invalid !== [] || count($valid) !== 1) {
            throw new BusinessRuleException(__('commands.errors.mail_invalid_address', ['value' => trim($value)]), 'commands.mail_no_address');
        }

        return $valid[0];
    }

    /** Text in der Sprache der Empfängerin nach der einen Regel für Inhalte (AppLocale::pick). */
    private static function text(mixed $text, string $locale): string
    {
        if (! is_array($text)) {
            return (string) $text;
        }

        return AppLocale::pick($text, $locale) ?? '';
    }
}
