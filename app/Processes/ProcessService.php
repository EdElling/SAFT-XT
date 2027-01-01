<?php

declare(strict_types=1);

namespace App\Processes;

use App\Apps\AppLock;
use App\Commands\CommandRisk;
use App\Commands\FieldRuleException;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\HumanTask;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\ProcessVersion;
use App\Models\User;
use App\Models\WorkItem;
use App\Work\Types\ProcessWork;
use App\Work\WorkNotifier;
use App\Work\WorkService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Starten, Vorschau bestätigen und Abbrechen einer Instanz (PROCESSES.md §7, §8.5). Jedes Stück läuft als Arbeit
 * ProcessWork mit der startenden Person (Nr. 19); gewartet wird in der Instanz (Vorschau).
 */
final class ProcessService
{
    public function __construct(
        private readonly ProcessApproval $approval,
        private readonly ProcessValidator $validator,
        private readonly ProcessExpressions $expressions,
        private readonly WorkService $work,
        private readonly ProcessExpiry $expiry,
        private readonly ProcessWaits $waits,
        private readonly CommandRisk $risk,
        private readonly WorkNotifier $notifier,
    ) {}

    /** So lange weckt eine Seite fällige Wartepunkte, wenn kein Cron läuft (B-142 P3.1); der Rest beim nächsten Öffnen. */
    public const float WAKE_ON_PAGE_SECONDS = 5.0;

    /**
     * Befehle, die die Person bei der Freigabe eines Vorschlags einzeln bestätigt (PROCESSES.md §11), zusätzlich zu allem,
     * was CommandRisk heikel nennt (B-142 P4.1, Nr. 91): Löschen und Ändern über eine Menge lassen sich zwar zurücknehmen,
     * treffen aber viel auf einmal.
     */
    public const array RISKY = ['record.delete', ProcessFormat::UPDATE_WHERE];

    /**
     * Vorschlag des Assistenten (B-051 P6a.1a, ARCHITECTURE Nr. 65, PROCESSES.md §11): die geprüfte Definition einfrieren,
     * die Auswahl jetzt ausführen (Treffer mit Version), einen Probelauf machen und die Pflichtgrenzen vorschlagen. Die
     * Instanz steht danach im Zustand „vorgeschlagen“ und wartet höchstens 24 Stunden auf die Freigabe der Person. Ein
     * offener Vorschlag derselben Sitzung wird ersetzt (Frage 37). Mit $after hängt der Vorschlag an einen fertigen Lauf
     * derselben Sitzung (Stufe B) und schreibt unter dessen Kennung. $params sind die Werte der Parameter „Datensatz“, die
     * SAFT aus den Verweisen der Auswahlkarten gebunden hat (P6a.1b, Nr. 53); die Definition selbst enthält keine Schlüssel.
     *
     * @param  array<string, mixed>  $document
     * @param  array<string, int|string>  $params
     *
     * @throws AuthorizationException ohne *Assistent: Daten bearbeiten* in der App
     * @throws BusinessRuleException Definition ungültig, Vorgänger unpassend, zu viele Treffer
     */
    public function propose(User $user, int $appId, array $document, ?AssistantSession $session = null, ?ProcessInstance $after = null, array $params = []): ProcessInstance
    {
        if (! ProcessPermissions::canPropose($user, $appId)) {
            throw new AuthorizationException(__('processes.errors.propose'));
        }

        $head = null;

        if ($after !== null) {
            $head = $after->head();

            if (! $after->isAdHoc() || ! $after->fromAssistant() || $after->user_id !== $user->id || $after->assistant_session_id !== $session?->id || $after->status !== ProcessInstance::DONE || $head->undone_at !== null) {
                throw new BusinessRuleException(__('processes.errors.after_invalid'), 'processes.after_invalid');
            }
        }

        return $this->openAdHoc($user, $appId, $document, $params, ProcessInstance::ASSISTANT, $session, $head);
    }

    /**
     * „Einmal ausführen, nicht speichern“ (B-275, ARCHITECTURE Nr. 117): Die Person führt den Stand ihres Editors ohne
     * Definition aus. Ablauf, Prüfung und Grenzen wie bei einem Vorschlag des Assistenten (Probelauf, dann ihre Freigabe),
     * aber mit jeder Parameterart, dem Recht *Eigene Automatisierungen* und der Kennung `process:<uuid>`. $document kommt
     * bereinigt aus OneOffDocument.
     *
     * @param  array<string, mixed>  $document
     * @param  array<string, mixed>  $params
     *
     * @throws AuthorizationException ohne *Eigene Automatisierungen* in der App
     * @throws BusinessRuleException Definition ungültig, Parameter ungültig, zu viele Treffer
     */
    public function proposeOnce(User $user, int $appId, array $document, array $params = []): ProcessInstance
    {
        if (! ProcessPermissions::canRunOnce($user, $appId)) {
            throw new AuthorizationException(__('processes.errors.run_once'));
        }

        return $this->openAdHoc($user, $appId, $document, $params, ProcessInstance::MANUAL);
    }

    /**
     * Gemeinsamer Kern von propose() und proposeOnce(): prüfen, einfrieren, Probelauf, Grenzen vorschlagen.
     *
     * @param  array<string, mixed>  $document
     * @param  array<string, mixed>  $params
     *
     * @throws AuthorizationException|BusinessRuleException
     */
    private function openAdHoc(User $user, int $appId, array $document, array $params, string $origin, ?AssistantSession $session = null, ?ProcessInstance $head = null): ProcessInstance
    {
        $validation = $this->validator->validate($document, $appId, proposal: true, once: $origin !== ProcessInstance::ASSISTANT, actor: $user);

        if (! $validation->ok()) {
            throw new BusinessRuleException(__('processes.errors.invalid_definition', ['message' => $validation->errors[0]['path'].': '.$validation->errors[0]['message']]), 'processes.invalid_definition');
        }

        $values = $this->params((array) ($document['params'] ?? []), $params, CarbonImmutable::now(), $appId);
        $process = ($document['kind'] ?? null) === ProcessFormat::PROCESS;

        if ($process) {
            $this->assertCallable($user, $appId, $document);
        }

        $instance = DB::transaction(function () use ($user, $appId, $document, $origin, $session, $head, $values, $process): ProcessInstance {
            if ($session !== null) {
                ProcessInstance::query()->where('assistant_session_id', $session->id)->where('status', ProcessInstance::PROPOSED)
                    ->update(['status' => ProcessInstance::REPLACED, 'finished_at' => now(), 'expires_at' => null]);
            }

            $instance = ProcessInstance::query()->create([
                'app_id' => $appId,
                'user_id' => $user->id,
                'origin' => $origin,
                'status' => ProcessInstance::PROPOSED,
                'definition' => $document,
                'assistant_session_id' => $session?->id,
                'parent_id' => $head?->id,
                'position' => $process ? ['path' => [0]] : ['index' => 0, 'hit' => 0],
                'params' => $values,
                'limits' => [],
                'counters' => [],
                'started_at' => now(),
                'expires_at' => now()->addHours(ProcessExpiry::PROPOSAL_HOURS),
            ]);

            // Ein Prozess (B-051 P6a.2a) wählt erst unterwegs aus; nur ein Lauf friert seine Treffer jetzt ein.
            if (! $process) {
                app(ProcessRunner::class)->freeze($instance);
            }

            return $instance;
        });

        $trial = app(ProcessTrial::class)->run($instance);
        $hits = count($instance->hitVersions());
        $perHit = $trial['tried'] === 0 ? 1.0 : $trial['records'] / $trial['tried'];
        $instance->update([
            // Mitteilungen nach aussen (PROCESSES.md §11, B-051 P6a.2b): Vorgabe 0, die Person erhöht sie bewusst.
            'limits' => [
                'max_records' => $process ? self::processRecords($document, $trial) : max(1, $hits, (int) ceil($perHit * $hits)),
                ...(ProcessFormat::sends((array) ($document['steps'] ?? [])) ? ['max_mails' => 0] : []),
            ],
            'proposal' => ['validation' => $validation->toArray(), 'trial' => $trial, 'risky' => $this->risky($document)],
        ]);

        return $instance->refresh();
    }

    /**
     * Vorgabe der Höchstzahl Datensätze eines Prozess-Vorschlags (B-051 P6a.2a): Der Probelauf kennt nur das erste Stück
     * bis zum ersten Wartepunkt. Dazu zählt je Befehl, der einen Datensatz schreibt, einer; was ein `foreach` nach einem
     * Wartepunkt trifft, weiss heute niemand. Die Person passt die Zahl bei der Freigabe an; erreicht, hält die Instanz an.
     *
     * @param  array<string, mixed>  $document
     * @param  array{records: int}  $trial
     */
    private static function processRecords(array $document, array $trial): int
    {
        $writes = 0;

        foreach (ProcessUndo::RECORD_COMMANDS as $command) {
            $writes += count(ProcessFormat::blocksOf((array) ($document['steps'] ?? []), $command));
        }

        return max(1, $trial['records'], $writes);
    }

    /**
     * Ein flüchtiger Prozess ruft nur Prozesse für alle auf, die die Person selbst starten darf (B-051 P6a.2a, Frage 28):
     * Der Unterprozess handelt dann mit seiner eigenen Wirkung. Geprüft beim Vorschlagen und Freigeben; beim Aufruf
     * prüft ProcessCalls noch einmal.
     *
     * @param  array<string, mixed>  $document
     *
     * @throws AuthorizationException
     */
    private function assertCallable(User $user, int $appId, array $document): void
    {
        foreach (ProcessFormat::callsOf((array) ($document['steps'] ?? [])) as $key) {
            $definition = ProcessDefinition::startTarget($appId, $key);

            if ($definition === null || ! ProcessPermissions::canStart($user, $definition)) {
                throw new AuthorizationException(__('processes.errors.call_start', ['name' => $definition?->displayName() ?? $key]));
            }
        }
    }

    /**
     * Vorschlag freigeben und ausführen (PROCESSES.md §11 „Freigeben“): nur die Person, die ihn bekommen hat; mit ihren
     * Grenzen, abgewählten Treffern (die Freigabe ist die Vorschau, Frage 36) und der Bestätigung jedes heiklen Schritts.
     * Danach läuft die Instanz als diese Person (Nr. 56, 65).
     *
     * @param  array{max_records?: int, max_mails?: int}  $limits
     * @param  list<int|string>  $deselected
     * @param  list<string>  $confirmed  Kennungen der bestätigten heiklen Schritte
     * @param  CarbonImmutable|null  $runUntil  „Laufzeit bis“ eines Prozesses (B-051 P6a.2a): höchstens 30 Tage, Vorgabe
     *                                          30 Tage ab jetzt
     *
     * @throws AuthorizationException|BusinessRuleException
     */
    public function approve(ProcessInstance $instance, User $user, array $limits = [], array $deselected = [], array $confirmed = [], ?CarbonImmutable $runUntil = null): ProcessInstance
    {
        $this->authorizeControl($instance, $user);
        $instance->refresh();
        $this->refuseExpired($instance);

        if (! $instance->isAdHoc() || $instance->status !== ProcessInstance::PROPOSED) {
            throw new BusinessRuleException(__('processes.errors.not_proposed'), 'processes.not_proposed');
        }

        if (! ProcessPermissions::canActAdHoc($user, $instance)) {
            throw new AuthorizationException(self::adHocRight($instance));
        }

        $risky = array_column((array) (((array) ($instance->proposal ?? []))['risky'] ?? []), 'id');

        if (array_diff($risky, $confirmed) !== []) {
            throw new BusinessRuleException(__('processes.errors.risky_unconfirmed'), 'processes.risky_unconfirmed');
        }

        $max = $limits['max_records'] ?? (((array) $instance->limits)['max_records'] ?? null);

        if (! is_int($max) || $max < 1) {
            throw new FieldRuleException(__('processes.errors.limit_invalid'), 'processes.limit_invalid', 'max_records');
        }

        // Versand (B-051 P6a.2b, F4): Ohne bewusst gesetzte Höchstzahl ginge nichts hinaus; die Freigabe verlangt sie.
        $limitsAfter = ['max_records' => $max];

        if (ProcessFormat::sends((array) ($instance->document()['steps'] ?? []))) {
            $mails = $limits['max_mails'] ?? (((array) $instance->limits)['max_mails'] ?? 0);

            if (! is_int($mails) || $mails < 1) {
                throw new FieldRuleException(__('processes.errors.mails_zero'), 'processes.mails_zero', 'max_mails');
            }

            $limitsAfter['max_mails'] = $mails;
        }

        $this->assertProposalRights($instance, $user);

        if ($instance->parent_id !== null && ProcessInstance::query()->whereKey($instance->head()->chainIds())->whereIn('status', ProcessInstance::OPEN)->exists()) {
            throw new BusinessRuleException(__('processes.errors.chain_open'), 'processes.chain_open');
        }

        // Der gewählte Datensatz (Parameter „Datensatz“) muss für die Person noch sichtbar sein (Nr. 53).
        $this->params((array) ($instance->document()['params'] ?? []), (array) $instance->params, CarbonImmutable::now(), (int) $instance->app_id);
        $until = null;

        if ($instance->isProcess()) {
            $until = $runUntil ?? AdHocActor::defaultRunUntil();

            if (! AdHocActor::allowed($until)) {
                throw new FieldRuleException(__('processes.errors.run_until_invalid', ['days' => AdHocActor::MAX_DAYS]), 'processes.run_until_invalid', 'run_until');
            }

            $this->assertCallable($user, (int) $instance->app_id, $instance->document());
        }

        $hits = array_keys($instance->hitVersions());
        $chosen = array_values(array_intersect(array_map('strval', $deselected), array_map('strval', $hits)));

        $this->continueIf($instance, ProcessInstance::PROPOSED, [
            'deselected' => $this->visible($instance, $chosen),
            'limits' => [...(array) $instance->limits, ...$limitsAfter],
            'status' => ProcessInstance::RUNNING,
            'approved_at' => now(),
            'expires_at' => null,
            'run_until' => $until,
        ]);

        return $this->drive($instance, $user);
    }

    /**
     * Rechte für Versand und Arbeiten eines Vorschlags (B-051 P6a.2b, F5): Die Person braucht *E-Mails: versenden*,
     * *Dokumente: versenden* und die Rechte zum Export, Import oder Start einer Arbeit wie von Hand. Datensätze prüft der
     * Befehl beim Schreiben selbst.
     *
     * @throws AuthorizationException|BusinessRuleException
     */
    private function assertProposalRights(ProcessInstance $instance, User $user): void
    {
        $validation = $this->validator->validate($instance->document(), (int) $instance->app_id, proposal: true, once: ! $instance->fromAssistant(), actor: $user);

        // Seit dem Vorschlag kann ein Leserecht weggefallen sein (B-259, Nr. 119).
        if (! $validation->ok()) {
            throw new BusinessRuleException(__('processes.errors.invalid_definition', ['message' => $validation->errors[0]['path'].': '.$validation->errors[0]['message']]), 'processes.invalid_definition');
        }

        $entries = array_values(array_filter($validation->derivedEffect()->toArray(), static fn (array $entry): bool => in_array($entry['command'], self::PROPOSAL_RIGHTS, true)));
        $missing = $this->approval->missingRights($user, DeclaredEffect::fromArray($entries), (int) $instance->app_id, $instance->document());

        if ($missing !== []) {
            throw new AuthorizationException(__('processes.errors.proposal_rights', ['rights' => implode(', ', $missing)]));
        }
    }

    /** Meldung zum Recht, das der Person für ihre einmalige Instanz fehlt, je nach Herkunft. */
    private static function adHocRight(ProcessInstance $instance): string
    {
        return (string) __($instance->fromAssistant() ? 'processes.errors.propose' : 'processes.errors.run_once');
    }

    /** Befehle, deren Rechte die Freigabe eines Vorschlags prüft (B-051 P6a.2b). */
    private const array PROPOSAL_RIGHTS = [ProcessFormat::MAIL, ProcessFormat::DOCUMENT_SEND, ProcessFormat::EXPORT_START, ProcessFormat::IMPORT_START, ProcessFormat::WORK_START];

    /**
     * „Laufzeit verlängern“ einer flüchtigen Instanz der Art `process` (B-051 P6a.2a, PROCESSES.md §11): nur die Person
     * selbst, höchstens 30 Tage ab jetzt. Hält SAFT die Instanz fest (Laufzeit erreicht, Recht fehlte), läuft sie danach
     * weiter, sofern ihr Recht gilt: Angehalten setzt sie fort, an einem Wartepunkt wartet sie weiter bzw. wird geweckt,
     * wenn ihre Zeit schon gekommen ist.
     *
     * @throws AuthorizationException|BusinessRuleException
     */
    public function extend(ProcessInstance $instance, User $user, CarbonImmutable $until): ProcessInstance
    {
        $this->authorizeControl($instance, $user);
        $instance->refresh();

        if (! $instance->isAdHoc() || ! $instance->isProcess() || ! $instance->isOpen() || $instance->approved_at === null) {
            throw new BusinessRuleException(__('processes.errors.not_extendable'), 'processes.not_extendable');
        }

        if (! AdHocActor::allowed($until)) {
            throw new FieldRuleException(__('processes.errors.run_until_invalid', ['days' => AdHocActor::MAX_DAYS]), 'processes.run_until_invalid', 'run_until');
        }

        if (! ProcessPermissions::canActAdHoc($user, $instance)) {
            throw new AuthorizationException(self::adHocRight($instance));
        }

        $held = $instance->approval_hold !== null;
        AdHocActor::release($instance, $until);

        if (! $held) {
            return $instance->refresh();
        }

        if ($instance->status === ProcessInstance::PAUSED && ! $instance->stoppedByLimit()) {
            $this->continueIf($instance, ProcessInstance::PAUSED, ['status' => ProcessInstance::RUNNING, 'message' => null, 'expires_at' => null]);

            return $this->drive($instance, $user);
        }

        if ($instance->status === ProcessInstance::WAITING && $instance->wakeDue()) {
            $this->wake($instance);
        }

        return $instance->refresh();
    }

    /**
     * Vorschlag verwerfen: Er hat nichts bewirkt und bleibt zum Nachvollziehen stehen.
     *
     * @throws AuthorizationException|BusinessRuleException
     */
    public function reject(ProcessInstance $instance, User $user): ProcessInstance
    {
        $this->authorizeControl($instance, $user);

        $changed = ProcessInstance::query()->whereKey($instance->id)->where('status', ProcessInstance::PROPOSED)
            ->update(['status' => ProcessInstance::REJECTED, 'finished_at' => now(), 'expires_at' => null]);

        if ($changed === 0) {
            throw new BusinessRuleException(__('processes.errors.not_proposed'), 'processes.not_proposed');
        }

        return $instance->refresh();
    }

    /**
     * Anhalten (PROCESSES.md §7.7, `process.pause`): wirkt vor dem nächsten Treffer und ist ungefährlich; fortsetzen wie
     * nach einem Fehler. Die angehaltene Instanz verfällt nach der Wartezeit (B-223).
     *
     * @throws AuthorizationException|BusinessRuleException
     */
    public function pause(ProcessInstance $instance, User $user): ProcessInstance
    {
        if (! $user->can('cancel', $instance)) {
            throw new AuthorizationException(__('processes.errors.control'));
        }

        $changed = ProcessInstance::query()->whereKey($instance->id)->where('status', ProcessInstance::RUNNING)
            ->update(['status' => ProcessInstance::PAUSED, 'message' => __('processes.messages.paused'), 'expires_at' => ProcessExpiry::deadline($instance)]);

        if ($changed === 0) {
            throw new BusinessRuleException(__('processes.errors.not_running'), 'processes.not_running');
        }

        return $instance->refresh();
    }

    /**
     * Heikle Schritte einer Definition (RISKY), auch in foreach und if.
     *
     * @param  array<string, mixed>  $document
     * @return list<array{id: string, command: string}>
     */
    public function risky(array $document): array
    {
        $found = [];

        foreach (array_unique([...self::RISKY, ...ProcessFormat::COMMANDS]) as $command) {
            foreach (ProcessFormat::blocksOf((array) ($document['steps'] ?? []), $command) as $block) {
                if (in_array($command, self::RISKY, true) || $this->risk->sensitive($command, $block)) {
                    $found[] = ['id' => (string) ($block['id'] ?? ''), 'command' => $command];
                }
            }
        }

        return $found;
    }

    /**
     * @param  array<string, mixed>  $input  Parameter aus dem Startdialog (Name => Wert)
     *
     * @throws AuthorizationException ohne Recht zum Starten
     * @throws BusinessRuleException inaktiv, nicht freigegeben, Freigabe ungültig, läuft schon, Parameter ungültig
     */
    public function start(ProcessDefinition $definition, array $input, User $user): ProcessInstance
    {
        if (! ProcessPermissions::canStart($user, $definition)) {
            throw new AuthorizationException(__('processes.errors.start'));
        }

        return $this->open($definition, $input, $user, ProcessInstance::MANUAL);
    }

    /**
     * Start nach Zeitplan (Aufgabenart „Prozess starten“, PROCESSES.md §8.5): mit den Vorgaben der Parameter; ein Lauf für
     * alle ohne Person mit der deklarierten Wirkung, ein persönlicher als Arbeit seiner Eigentümerin (Nr. 19, 51). Ob
     * der Lauf gerade starten darf (aktiv, Eigentümerin, offene Instanz), prüft die Aufgabe vorher.
     *
     * @throws BusinessRuleException inaktiv, Freigabe ungültig, läuft schon, Parameter ungültig
     * @throws AuthorizationException persönlicher Lauf, dessen Eigentümerin ihn nicht mehr nutzen darf
     */
    public function startScheduled(ProcessDefinition $definition): ProcessInstance
    {
        $owner = null;

        if ($definition->isPersonal()) {
            $owner = $definition->owner;

            if ($owner === null || ! ProcessPermissions::owns($owner, $definition)) {
                throw new AuthorizationException(__('processes.errors.start'));
            }
        }

        return $this->open($definition, [], $owner, ProcessInstance::SCHEDULE);
    }

    /**
     * Prozess für einen Datensatz starten (B-142 P3.2, ARCHITECTURE Nr. 87, PROCESSES.md §9): beim Speichern (Kurzform
     * `trigger.on: record`) bzw. aus einer Regel (`process.start`), aufgerufen **nach dem Commit** des auslösenden
     * Schreibvorgangs (ProcessTriggers). Die auslösende Person braucht kein Startrecht: Der Prozess handelt mit seiner
     * freigegebenen Wirkung; sie ist im ersten Stück der `causer`, nach dem ersten Wartepunkt handelt niemand (Nr. 86).
     * Je Prozess und Datensatz gibt es höchstens eine offene Instanz. Das erste Stück läuft sofort.
     *
     * Wirft nie: Der Schreibvorgang ist committet, ein Fehler hier darf ihn nicht scheitern lassen.
     *
     * @param  array<string, mixed>  $input  Werte der Parameter (Name => Wert)
     * @param  string  $origin  ProcessInstance::RULE oder RECORD
     */
    public function startForRecord(int $definitionId, int $tableId, int|string $key, array $input, ?int $userId, string $origin, int $depth): ?ProcessInstance
    {
        try {
            $definition = ProcessDefinition::query()->processes()->find($definitionId);
            $version = $definition?->currentVersion();

            if ($definition === null || $version === null || ! $definition->is_active) {
                return null;
            }

            if (($problem = $this->approval->problem($version)) !== null) {
                $this->approval->invalidate($definition, $problem);

                return null;
            }

            $user = $userId === null ? null : User::query()->find($userId);
            $moment = CarbonImmutable::now();
            $params = $this->params((array) ($version->document()['params'] ?? []), $input, $moment, $definition->app_id, CustomTable::query()->find($tableId), [$key]);

            return $this->openForRecord($definition, $version, $params, $user, $origin, $tableId, $key, $depth);
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Start von Hand am Datensatz (B-272 W1, WORKFLOWS.md §3.2): ein Prozess mit `trigger.manual` für die gewählten
     * Datensätze, je Datensatz eine Instanz mit Herkunft `manual`; die Person ist die startende Person (sie kann
     * zurückziehen) und im ersten Stück der `causer`. Alle bekommen dieselben Parameter, geprüft einmal für alle
     * Datensätze (eine Person muss alle lesen). Übersprungen werden Datensätze, die die Person nicht sieht, und solche,
     * für die der Prozess schon offen ist.
     *
     * @param  list<int|string>  $keys
     * @param  array<string, mixed>  $input
     * @return array{started: list<ProcessInstance>, running: int, hidden: int}
     *
     * @throws AuthorizationException ohne Recht
     * @throws BusinessRuleException nicht (mehr) startbar, Freigabe ungültig, zu viele Datensätze, App gesperrt
     * @throws FieldRuleException Parameter ungültig
     */
    public function startManually(ProcessDefinition $definition, CustomTable $table, array $keys, array $input, User $user): array
    {
        if (! ProcessPermissions::canStartForRecord($user, $definition, $table)) {
            throw new AuthorizationException(__('processes.errors.manual_forbidden'));
        }

        $trigger = collect(app(ProcessTriggers::class)->manual((int) $table->id))
            ->first(static fn (array $one): bool => $one['definition']->id === $definition->id);

        if ($trigger === null) {
            throw new BusinessRuleException(__('processes.errors.manual_inactive', ['name' => $definition->displayName()]), 'processes.manual_inactive');
        }

        $version = $trigger['version'];

        if (($problem = $this->approval->problem($version)) !== null) {
            $this->approval->invalidate($definition, $problem);

            throw new BusinessRuleException(__('processes.errors.approval_invalid', ['reason' => __('processes.approval.'.$problem)]), 'processes.approval_invalid');
        }

        $keys = array_values(array_unique(array_map(static fn (int|string $key): string => (string) $key, $keys)));
        $max = (int) config('processes.manual_start_max', 50);

        if (count($keys) > $max) {
            throw new BusinessRuleException(__('processes.errors.manual_too_many', ['max' => $max]), 'processes.manual_too_many');
        }

        // Nur Datensätze, die die Person sieht und die nicht im Papierkorb liegen.
        $model = DynamicRecord::forTable($table);
        $visible = $model->newQuery()->whereKey($keys)
            ->when($model->hasSoftDeleteColumn(), static fn ($query) => $query->whereNull($model->qualifyColumn('deleted_at')))
            ->pluck($model->getQualifiedKeyName())->map(static fn (mixed $key): string => (string) $key)->all();
        $visible = array_values(array_intersect($keys, $visible));

        $params = $this->params((array) ($trigger['document']['params'] ?? []), $input, CarbonImmutable::now(), $definition->app_id, $table, $visible);
        $started = [];

        foreach ($visible as $key) {
            $instance = $this->openForRecord($definition, $version, $params, $user, ProcessInstance::MANUAL, (int) $table->id, ctype_digit($key) ? (int) $key : $key, 0);

            if ($instance !== null) {
                $started[] = $instance;
            }
        }

        return ['started' => $started, 'running' => count($visible) - count($started), 'hidden' => count($keys) - count($visible)];
    }

    /**
     * Instanz für einen Datensatz anlegen und ihr erstes Stück sofort ausführen; null, wenn für den Prozess und den
     * Datensatz schon eine Instanz offen ist.
     *
     * @param  array<string, mixed>  $params
     *
     * @throws BusinessRuleException App zwischen Commit und Start gesperrt (Nr. 33)
     */
    private function openForRecord(ProcessDefinition $definition, ProcessVersion $version, array $params, ?User $user, string $origin, int $tableId, int|string $key, int $depth): ?ProcessInstance
    {
        $moment = CarbonImmutable::now();

        $instance = DB::transaction(function () use ($definition, $version, $params, $user, $moment, $origin, $tableId, $key, $depth): ?ProcessInstance {
            // Höchstens eine offene Instanz je Prozess und Datensatz: die Definition sperren, dann prüfen.
            ProcessDefinition::query()->whereKey($definition->id)->lockForUpdate()->first();

            if ($definition->instances()->whereIn('status', ProcessInstance::OPEN)->where('record_table_id', $tableId)->where('record_key', (string) $key)->exists()) {
                return null;
            }

            return ProcessInstance::query()->create([
                'process_definition_id' => $definition->id,
                'process_version_id' => $version->id,
                'app_id' => $definition->app_id,
                'record_table_id' => $tableId,
                'record_key' => (string) $key,
                'depth' => $depth,
                'user_id' => $user?->id,
                'origin' => $origin,
                'status' => ProcessInstance::RUNNING,
                'position' => ['path' => [0]],
                'params' => $params,
                'limits' => (array) ($version->document()['limits'] ?? []),
                'counters' => [],
                'started_at' => $moment,
            ]);
        });

        if ($instance === null) {
            return null;
        }

        // Ein Stück ist kurz (eine Transaktion): gleich hier ausführen, auch innerhalb einer laufenden Arbeit.
        try {
            $item = $this->work->startAndAdvance(ProcessWork::KEY, ['instance' => $instance->id], $user, $instance->app_id);
        } catch (BusinessRuleException $e) {
            // Die App wurde zwischen Commit und Start gesperrt (Sicherung, Wiederherstellen, Nr. 33): Es ist noch
            // nichts geschehen, die Instanz entfällt.
            $instance->delete();

            throw $e;
        }

        $instance->update(['work_item_id' => $item->id]);

        return $instance;
    }

    /**
     * Instanz anlegen und das erste Stück starten.
     *
     * @param  array<string, mixed>  $input
     */
    private function open(ProcessDefinition $definition, array $input, ?User $user, string $origin): ProcessInstance
    {
        // Eine Regel (B-142 P2.1) läuft beim Speichern, nicht als Instanz.
        if ($definition->isRule()) {
            throw new BusinessRuleException(__('rules.errors.not_startable'), 'rules.not_startable');
        }

        $version = $definition->currentVersion();

        if (! $definition->is_active || $version === null) {
            throw new BusinessRuleException(__('processes.errors.inactive', ['name' => $definition->displayName()]), 'processes.inactive');
        }

        // Ein Prozess mit Datensatz (B-142 P3.2) beginnt beim Speichern bzw. aus einer Regel, nicht von Hand.
        if (ProcessTriggers::table($version->document()) !== null) {
            throw new BusinessRuleException(__('processes.errors.record_trigger', ['name' => $definition->displayName()]), 'processes.record_trigger');
        }

        // Persönlicher Lauf (Nr. 51): keine Freigabe, aber bei jedem Start gültig nach den Regeln für persönliche Läufe.
        if ($definition->isPersonal()) {
            $validation = $this->validator->validate($version->document(), $definition->app_id, personal: true, actor: $definition->owner);

            if (! $validation->ok()) {
                throw new BusinessRuleException(__('processes.errors.invalid_definition', ['message' => $validation->errors[0]['path'].': '.$validation->errors[0]['message']]), 'processes.invalid_definition');
            }
        } elseif (($problem = $this->approval->problem($version)) !== null) {
            $this->approval->invalidate($definition, $problem);

            throw new BusinessRuleException(__('processes.errors.approval_invalid', ['reason' => __('processes.approval.'.$problem)]), 'processes.approval_invalid');
        }

        // Ein Prozess (B-142 P3.1, Nr. 86) hat mehrere offene Instanzen und verfällt nicht.
        $single = ! $definition->isProcess();

        // Ohne Cron (B-223): eine abgelaufene wartende bzw. angehaltene Instanz jetzt abbrechen, mit Protokoll und Mitteilung.
        if ($single) {
            $this->expiry->expireFor($definition);
        }

        $moment = CarbonImmutable::now();
        $params = $this->params((array) ($version->document()['params'] ?? []), $input, $moment, $definition->app_id);

        $instance = DB::transaction(function () use ($definition, $version, $params, $user, $moment, $origin, $single): ProcessInstance {
            // Höchstens eine offene Instanz je Definition (§8.4): die Definition sperren, dann prüfen.
            $open = null;

            if ($single) {
                ProcessDefinition::query()->whereKey($definition->id)->lockForUpdate()->first();
                $open = $definition->openInstance();
            }

            if ($open !== null) {
                throw new BusinessRuleException(__('processes.errors.already_running', ['name' => $definition->displayName(), 'open' => $open->startedBy()]), 'processes.already_running');
            }

            return ProcessInstance::query()->create([
                'process_definition_id' => $definition->id,
                'process_version_id' => $version->id,
                'app_id' => $definition->app_id,
                'user_id' => $user?->id,
                'origin' => $origin,
                'status' => ProcessInstance::RUNNING,
                'position' => $single ? ['index' => 0, 'hit' => 0] : ['path' => [0]],
                'params' => $params,
                'limits' => (array) ($version->document()['limits'] ?? []),
                'counters' => [],
                'started_at' => $moment,
            ]);
        });

        return $this->drive($instance, $user);
    }

    /**
     * Vorschau bestätigen: abgewählte Treffer festhalten (nur sichtbare lassen sich abwählen) und weiterlaufen.
     *
     * @param  list<int|string>  $deselected
     *
     * @throws AuthorizationException|BusinessRuleException
     */
    public function confirm(ProcessInstance $instance, array $deselected, User $user): ProcessInstance
    {
        $this->authorizeControl($instance, $user);
        $instance->refresh();
        $this->refuseExpired($instance);
        $this->refuseWithoutApproval($instance);

        if ($instance->status !== ProcessInstance::WAITING) {
            throw new BusinessRuleException(__('processes.errors.not_waiting'), 'processes.not_waiting');
        }

        $hits = array_keys($instance->hitVersions());
        $chosen = array_values(array_intersect(array_map('strval', $deselected), array_map('strval', $hits)));
        $visible = $this->visible($instance, $chosen);
        $position = (array) $instance->position;

        // Bedingt fortsetzen: Hat die Aufgabe die Instanz eben abgebrochen, läuft sie nicht weiter (B-223).
        $this->continueIf($instance, ProcessInstance::WAITING, [
            'deselected' => $visible,
            'status' => ProcessInstance::RUNNING,
            'position' => ['index' => (int) ($position['index'] ?? 0) + 1, 'hit' => 0],
            'expires_at' => null,
        ]);

        return $this->drive($instance, $user);
    }

    /**
     * Angehaltene Instanz fortsetzen (§7.7), z. B. nach einem Fehler mit `on_error: pause`. Ist eine Grenze ausgeschöpft,
     * hielte sie sofort wieder an: dann abbrechen und mit höherer Grenze neu starten.
     *
     * @throws AuthorizationException|BusinessRuleException
     */
    public function resume(ProcessInstance $instance, User $user): ProcessInstance
    {
        $this->authorizeControl($instance, $user);
        $instance->refresh();
        $this->refuseExpired($instance);
        $this->refuseWithoutApproval($instance);

        if ($instance->status !== ProcessInstance::PAUSED) {
            throw new BusinessRuleException(__('processes.errors.not_paused'), 'processes.not_paused');
        }

        if ($instance->stoppedByLimit()) {
            throw new BusinessRuleException(__('processes.errors.limit_paused'), 'processes.limit_paused');
        }

        $this->continueIf($instance, ProcessInstance::PAUSED, ['status' => ProcessInstance::RUNNING, 'message' => null, 'expires_at' => null]);

        return $this->drive($instance, $user);
    }

    /**
     * Instanz an einem Wartepunkt auf Zeit wecken (B-142 P3.1, ARCHITECTURE Nr. 86, PROCESSES.md §7.3). Ohne $by weckt
     * die Aufgabenart „Prozesse fortsetzen“ (bzw. eine Seite ohne Cron), sobald die Weckzeit erreicht ist; mit $by
     * überspringt, wer die Prozesse der App verwaltet, die restliche Wartezeit („Jetzt fortsetzen“). In beiden Fällen
     * läuft das nächste Stück **ohne Person** mit der deklarierten Wirkung (Frage 34): Das Ergebnis hängt nicht davon
     * ab, wer weckt. Nicht geweckt wird, solange die App gesperrt ist (Nr. 33) oder die Freigabe nicht gilt (Nr. 83).
     *
     * @return bool ob die Instanz geweckt wurde
     *
     * @throws AuthorizationException|BusinessRuleException nur mit $by
     */
    public function wake(ProcessInstance $instance, ?User $by = null): bool
    {
        $instance->refresh();
        $manual = $by !== null;

        if ($manual && ! ProcessPermissions::canManage($by, $instance->app_id)) {
            throw new AuthorizationException(__('processes.errors.control'));
        }

        // Eine Aufgabe für Menschen (B-142 P3.3, Nr. 88) lässt sich nicht überspringen: Die Verwaltung erledigt sie.
        // Ebenso wenig das Ende eines Unterprozesses (B-142 P3.4a): Er läuft für sich weiter.
        if (! $instance->waitsAtWaitPoint() || (! $manual && ! $instance->wakeDue()) || ($manual && ($instance->waitsForTask() || $instance->waitsForCall() || $instance->waitsForWork()))) {
            return $manual ? throw new BusinessRuleException(__('processes.errors.not_waiting_time'), 'processes.not_waiting_time') : false;
        }

        return $this->reopen($instance, $manual ? 'manual' : 'time', $manual);
    }

    /**
     * Eine Aufgabe für Menschen ist erledigt (B-142 P3.3, ARCHITECTURE Nr. 88): Wartet die Instanz an ihr, läuft das
     * nächste Stück sofort, mit der deklarierten Wirkung und der erledigenden Person als `causer` (Frage 34). Ist die App
     * gesperrt oder die Freigabe ungültig, bleibt die Instanz mit fälliger Weckzeit stehen und läuft danach von selbst
     * weiter (wakeDue()); das Ergebnis steht an der Aufgabe.
     */
    public function continueAfterTask(ProcessInstance $instance, HumanTask $task, User $user): void
    {
        $instance->refresh();

        if (! $instance->waitsForTask() || (int) (((array) $instance->position)['task'] ?? 0) !== $task->id) {
            return;
        }

        if (! $this->reopen($instance, 'task', false, $user)) {
            ProcessInstance::query()->whereKey($instance->id)->where('status', ProcessInstance::WAITING)->update(['wake_at' => now()]);
        }
    }

    /**
     * Eine Arbeit ist zu Ende (B-142 P4.3, ARCHITECTURE Nr. 93): Wartet die Instanz auf sie, läuft das nächste Stück
     * sofort, ohne Person wie nach jedem Wartepunkt; es übernimmt Zustand, Zahl und Datei der Arbeit. Ist die App gesperrt
     * oder die Freigabe ungültig, bleibt die Instanz mit fälliger Weckzeit stehen und läuft danach von selbst weiter.
     *
     * @return bool ob die Instanz weiterlief
     */
    public function workEnded(ProcessInstance $instance, WorkItem $item): bool
    {
        $instance->refresh();

        if (! $instance->waitsForWork() || (int) (((array) $instance->position)['work'] ?? 0) !== $item->id) {
            // Nicht mehr an diesem Wartepunkt (beendet, abgebrochen): Das Abonnement ist hinfällig.
            if (! $instance->isOpen()) {
                $this->waits->release($instance);
            }

            return false;
        }

        if ($item->isOpen()) {
            return false;
        }

        if (! $this->reopen($instance, 'work', false)) {
            ProcessInstance::query()->whereKey($instance->id)->where('status', ProcessInstance::WAITING)->update(['wake_at' => now()]);

            return false;
        }

        return true;
    }

    /**
     * Wartepunkt auf einen Datensatz neu prüfen (B-142 P3.2, Nr. 87): aufgerufen, wenn der Schreibweg das Abonnement
     * markiert hat (ProcessWaits), nach dem Commit bzw. von der Aufgabenart „Prozesse fortsetzen“. Gilt die Bedingung
     * (oder gibt es den Datensatz nicht mehr), läuft das nächste Stück – ohne Person, wie nach jedem Wartepunkt; sonst
     * wartet die Instanz weiter und die Markierung ist gelöscht. Solange die App gesperrt ist oder die Freigabe nicht
     * gilt, bleibt die Markierung stehen.
     *
     * @return bool ob die Instanz weiterlief
     */
    public function recheck(ProcessInstance $instance): bool
    {
        $instance->refresh();

        if (! $instance->waitsForRecord()) {
            // Nicht mehr an diesem Wartepunkt (beendet, abgebrochen): Das Abonnement ist hinfällig.
            if (! $instance->isOpen() || $instance->status !== ProcessInstance::RUNNING) {
                $this->waits->release($instance);
            }

            return false;
        }

        if (! $this->reopen($instance, 'record', false)) {
            return false;
        }

        return ! $instance->refresh()->waitsForRecord();
    }

    /**
     * Wartende Instanz eines Prozesses öffnen und ihr nächstes Stück ausführen.
     *
     * @param  'time'|'manual'|'record'|'task'|'call'|'work'  $woken
     * @param  User|null  $user  wer das Stück auslöst (`causer`): die Person, die eine Aufgabe erledigt hat (Nr. 88)
     *
     * @throws BusinessRuleException nur mit $throw
     */
    private function reopen(ProcessInstance $instance, string $woken, bool $throw, ?User $user = null): bool
    {
        try {
            app(AppLock::class)->assertUnlocked($instance->app_id);
            $this->refuseWithoutApproval($instance);
        } catch (BusinessRuleException $e) {
            return $throw ? throw $e : false;
        }

        $position = [...(array) $instance->position, 'woken' => $woken];
        // Die Frist eines Wartepunkts auf einen Datensatz bleibt in der Position stehen (`wake`), bis er verlassen ist.
        $changed = ProcessInstance::query()->whereKey($instance->id)->where('status', ProcessInstance::WAITING)
            ->whereNull('approval_hold')
            ->update(['status' => ProcessInstance::RUNNING, 'wake_at' => null, 'message' => null, 'position' => json_encode($position)]);
        $instance->refresh();

        if ($changed === 0) {
            return $throw ? throw new BusinessRuleException(__('processes.errors.not_waiting_time'), 'processes.not_waiting_time') : false;
        }

        // Eine flüchtige Instanz handelt nach jedem Wartepunkt als ihre Person (B-051 P6a.2a, Frage 34), gleich wer weckt;
        // ein persönlicher Lauf nach dem Warten auf eine Arbeit als seine Eigentümerin (Nr. 51, 116).
        if ($instance->isAdHoc()) {
            $user = $instance->user;
        } elseif ($instance->isPersonal()) {
            $user = $instance->process_definition?->owner;
        }

        // Ein Stück ist kurz (eine Transaktion): gleich hier ausführen, statt auf den nächsten Treiber zu warten.
        $item = $this->work->startAndAdvance(ProcessWork::KEY, ['instance' => $instance->id], $user, $instance->app_id);
        $instance->update(['work_item_id' => $item->id]);

        // Nach einem Wartepunkt sieht die Person der Instanz nicht zu, auch wenn das Stück hier im Request endet: Es
        // meldet sich wie unter dem Scheduler (fertig, fehlgeschlagen, angehalten; am nächsten Wartepunkt nichts).
        if (! $item->isOpen()) {
            $this->notifier->concluded($item);
        }

        return true;
    }

    /**
     * Alle fälligen Instanzen wecken (Aufgabenart „Prozesse fortsetzen“), oder nur die einer Definition (ohne Cron: beim
     * Öffnen der Seite des Prozesses bzw. der Instanz).
     *
     * @return list<ProcessInstance> die geweckten
     */
    public function wakeDue(?ProcessDefinition $definition = null, ?float $deadline = null): array
    {
        // Zuerst die Wartepunkte auf einen Datensatz, deren Abonnement der Schreibweg markiert hat (B-142 P3.2), dann
        // Arbeiten, deren Ende niemand gemeldet hat (B-142 P4.3).
        $woken = [...$this->waits->checkTouched($definition?->id, $deadline), ...$this->waits->workDue($definition?->id, $deadline)];
        $due = ProcessInstance::query()->where('status', ProcessInstance::WAITING)->whereNotNull('wake_at')->where('wake_at', '<=', now())
            ->whereNull('approval_hold')
            ->when($definition !== null, static fn ($query) => $query->where('process_definition_id', $definition->id))
            ->orderBy('wake_at')->orderBy('id')->get();

        foreach ($due as $instance) {
            if ($deadline !== null && microtime(true) >= $deadline) {
                break;
            }

            if ($this->wake($instance)) {
                $woken[] = $instance;
            }
        }

        return $woken;
    }

    /**
     * „Schritt wiederholen“ (B-142 P3.4b, ARCHITECTURE Nr. 90, PROCESSES.md §7.7): Ein Prozess, der an einem Fehler in
     * einem Schritt oder an einem gescheiterten Unterprozess fehlgeschlagen ist, läuft ab dem letzten Wartepunkt noch
     * einmal – das gescheiterte Stück war zurückgerollt. In einem `foreach` beginnt er beim gescheiterten Treffer. Die
     * gescheiterte Protokollzeile bleibt, der neue Versuch protokolliert unter der nächsten Nummer (`attempt`). Das
     * Stück läuft mit der deklarierten Wirkung; `causer` ist, wer wiederholt (wie beim Erledigen einer Aufgabe,
     * Frage 34). Nicht, solange die App gesperrt ist oder die Freigabe nicht gilt.
     *
     * @throws AuthorizationException|BusinessRuleException
     */
    public function retry(ProcessInstance $instance, User $user): ProcessInstance
    {
        if (! ProcessPermissions::canRetryInstance($user, $instance)) {
            throw new AuthorizationException(__('processes.errors.control'));
        }

        $instance->refresh();

        if (($problem = $instance->retryProblem()) !== null) {
            throw new BusinessRuleException(__('processes.errors.retry_'.$problem), 'processes.retry_'.$problem);
        }

        app(AppLock::class)->assertUnlocked($instance->app_id);
        $version = $instance->process_version;

        if ($version !== null && ($invalid = $this->approval->problem($version)) !== null) {
            throw new BusinessRuleException(__('processes.errors.approval_hold', ['reason' => __('processes.approval.'.$invalid)]), 'processes.approval_hold');
        }

        if (($invalid = AdHocActor::problem($instance)) !== null) {
            throw new BusinessRuleException(__('processes.errors.adhoc_hold', ['reason' => __('processes.approval.'.$invalid)]), 'processes.adhoc_hold');
        }

        $position = (array) $instance->position;
        $failed = ProcessStep::query()->where('process_instance_id', $instance->id)->where('status', ProcessStep::FAILED)
            ->where('attempt', $instance->attempt())->orderByDesc('id')->value('block');

        // Gescheiterter Treffer eines `foreach` (`on_error: fail`): Die Position steht schon dahinter.
        if ((int) ($position['hit'] ?? 0) > 0 && ProcessFormat::blockKind($instance->document(), (string) $failed) === ProcessFormat::FOREACH) {
            $position['hit'] = (int) $position['hit'] - 1;
        }

        $counters = $instance->counter();
        $counters[ProcessInstance::RETRIES] = $instance->attempt() + 1;

        $changed = ProcessInstance::query()->whereKey($instance->id)->where('status', ProcessInstance::FAILED)->whereNull('undone_at')->update([
            'status' => ProcessInstance::RUNNING,
            'message' => null,
            'finished_at' => null,
            'wake_at' => null,
            'position' => json_encode($position),
            'counters' => json_encode($counters),
        ]);
        $instance->refresh();

        if ($changed === 0) {
            throw new BusinessRuleException(__('processes.errors.retry_not_failed'), 'processes.retry_not_failed');
        }

        // Ein Stück ist kurz (eine Transaktion): gleich hier ausführen, wie nach einem Wartepunkt.
        $item = $this->work->startAndAdvance(ProcessWork::KEY, ['instance' => $instance->id], $user, $instance->app_id);
        $instance->update(['work_item_id' => $item->id]);

        return $instance->refresh();
    }

    /**
     * Abbrechen: wer steuern darf und, auch bei persönlichen Läufen, wer die Läufe der App verwaltet; die Eigentümerin
     * erfährt, wer ihren Lauf abgebrochen hat.
     *
     * @throws AuthorizationException
     */
    public function cancel(ProcessInstance $instance, User $user): ProcessInstance
    {
        if (! $user->can('cancel', $instance)) {
            throw new AuthorizationException(__('processes.errors.control'));
        }

        $instance->refresh();

        if (! $instance->isOpen()) {
            return $instance;
        }

        $this->stop($instance, (string) __('processes.messages.cancelled'));

        $definition = $instance->process_definition;

        if ($definition !== null && $definition->isPersonal()) {
            ProcessNotices::interventionToOwner($definition, $user, 'cancelled');
        }

        if ($instance->isAdHoc() && $instance->user_id !== $user->id && $instance->user !== null) {
            ProcessNotices::adHocCancelled($instance, $user);
        }

        return $instance->refresh();
    }

    /**
     * Persönlichen Lauf abschalten (Eigentümerin oder Verwaltung der App): inaktiv, sein Zeitplan ruht; die
     * Eigentümerin erfährt, wer ihn abgeschaltet hat.
     *
     * @throws AuthorizationException
     */
    public function deactivate(ProcessDefinition $definition, User $user): void
    {
        if (! $user->can('deactivate', $definition)) {
            throw new AuthorizationException(__('processes.errors.manage'));
        }

        $definition->update(['is_active' => false]);
        app(ProcessSchedule::class)->pause($definition);
        ProcessNotices::interventionToOwner($definition, $user, 'deactivated');
    }

    /** Offene Instanz abbrechen, weil das Konto ihrer Eigentümerin endgültig gelöscht wird (PersonalAutomations). */
    public function abandon(ProcessInstance $instance, string $message): void
    {
        if ($instance->isOpen()) {
            $this->stop($instance, $message);
        }
    }

    /**
     * Instanz abbrechen, ohne Rechte zu prüfen: Zustand, Abonnements, laufende Arbeit. Wartet sie auf einen Unterprozess
     * (B-142 P3.4a), wird dieser mit abgebrochen; Unterprozesse ohne Warten laufen weiter.
     */
    private function stop(ProcessInstance $instance, string $message): void
    {
        $callee = $instance->waitingCall();
        // Arbeit, auf die die Instanz wartet (B-142 P4.3): mit abbrechen; ein Import räumt dabei auf (CleansUp).
        $awaited = $instance->waitingWork();
        $instance->update(['status' => ProcessInstance::CANCELLED, 'finished_at' => now(), 'wake_at' => null, 'message' => $message]);
        $this->waits->release($instance);
        $item = $instance->work_item_id === null ? null : WorkItem::query()->find($instance->work_item_id);

        if ($item !== null && $item->isOpen()) {
            $this->work->cancel($item);
        }

        if ($awaited !== null && $awaited->isOpen()) {
            $this->work->cancel($awaited);
        }

        if ($callee !== null && $callee->isOpen()) {
            $this->stop($callee, (string) __('processes.messages.caller_cancelled'));
        }
    }

    /**
     * Erstes Stück eines Unterprozesses ausführen (B-142 P3.4a), nach dem Commit des Stücks, das ihn angelegt hat
     * (ProcessCalls). Handelnde Person ist, wer das Stück des Aufrufers auslöste (nach einem Wartepunkt niemand). Lässt
     * er sich nicht starten (App inzwischen gesperrt), endet er „fehlgeschlagen“, und ein wartender Aufrufer läuft weiter.
     */
    public function driveCalled(int $id): void
    {
        $instance = ProcessInstance::query()->find($id);

        if ($instance === null || $instance->status !== ProcessInstance::RUNNING || $instance->work_item_id !== null) {
            return;
        }

        $user = auth()->user();

        try {
            $item = $this->work->startAndAdvance(ProcessWork::KEY, ['instance' => $instance->id], $user instanceof User ? $user : null, $instance->app_id);
            $instance->update(['work_item_id' => $item->id]);
        } catch (Throwable $e) {
            // Das Stück des Aufrufers ist committet; ein Fehler hier darf es nicht scheitern lassen.
            if (! $e instanceof BusinessRuleException) {
                report($e);
            }

            $instance->refresh();

            if ($instance->isOpen()) {
                $instance->update(['status' => ProcessInstance::FAILED, 'finished_at' => now(), 'message' => $e->getMessage()]);
            }
        }
    }

    /**
     * Ein Unterprozess ist zu Ende (B-142 P3.4a): Wartet sein Aufrufer auf ihn, läuft das nächste Stück des Aufrufers
     * sofort, ohne Person (wie nach jedem Wartepunkt, Nr. 86 Punkt 5). Ist die App gesperrt oder die Freigabe ungültig,
     * bleibt der Aufrufer mit fälliger Weckzeit stehen und läuft danach von selbst weiter.
     */
    public function calledEnded(int $id): void
    {
        $callee = ProcessInstance::query()->find($id);
        $caller = $callee?->caller_id === null ? null : ProcessInstance::query()->find($callee->caller_id);

        if ($caller === null || ! $caller->waitsForCall() || (int) (((array) $caller->position)['instance'] ?? 0) !== $callee->id) {
            return;
        }

        if (! $this->reopen($caller, 'call', false)) {
            ProcessInstance::query()->whereKey($caller->id)->where('status', ProcessInstance::WAITING)->update(['wake_at' => now()]);
        }
    }

    /** Startende Person oder wer die Läufe der App verwaltet (ProcessInstancePolicy). */
    public function canControl(ProcessInstance $instance, User $user): bool
    {
        return $user->can('update', $instance);
    }

    /**
     * Abgelaufene Instanz (B-223): abbrechen und ablehnen.
     *
     * @throws BusinessRuleException
     */
    private function refuseExpired(ProcessInstance $instance): void
    {
        if ($instance->expired()) {
            $this->expiry->expire($instance);
            $hours = ProcessExpiry::hours($instance);

            throw new BusinessRuleException(trans_choice('processes.errors.expired', $hours, ['hours' => $hours]), 'processes.expired');
        }
    }

    /**
     * Festgehaltene Instanz (B-225, Nr. 83) bzw. Freigabe inzwischen ungültig: ablehnen, bis neu freigegeben ist. Gilt
     * die Freigabe nicht mehr, wird der Lauf hier inaktiv und die Instanz festgehalten.
     *
     * @throws BusinessRuleException
     */
    private function refuseWithoutApproval(ProcessInstance $instance): void
    {
        // Flüchtige Instanz (B-051 P6a.2a): Fehlt der Person Konto oder Recht oder ist die Laufzeit um, festhalten.
        if ($instance->approval_hold === null && ($problem = AdHocActor::problem($instance)) !== null) {
            AdHocActor::hold($instance, $problem);
        }

        if ($instance->approval_hold !== null && $instance->isAdHoc()) {
            throw new BusinessRuleException(__('processes.errors.adhoc_hold', ['reason' => __('processes.approval.'.$instance->approval_hold)]), 'processes.adhoc_hold');
        }

        $definition = $instance->process_definition;
        $version = $instance->process_version;

        if ($instance->approval_hold === null && $definition !== null && $version !== null && ! $instance->isAdHoc() && ! $instance->isPersonal()
            && ($problem = $this->approval->problem($version)) !== null) {
            $this->approval->invalidate($definition, $problem);
            app(ApprovalHold::class)->hold($instance, $problem);
        }

        if ($instance->approval_hold !== null) {
            throw new BusinessRuleException(__('processes.errors.approval_hold', ['reason' => __('processes.approval.'.$instance->approval_hold)]), 'processes.approval_hold');
        }
    }

    /**
     * Zustand nur wechseln, wenn die Instanz noch so steht und nicht abgelaufen ist (gegen den gleichzeitigen Ablauf).
     *
     * @param  array<string, mixed>  $values
     *
     * @throws BusinessRuleException
     */
    private function continueIf(ProcessInstance $instance, string $status, array $values): void
    {
        $changed = ProcessInstance::query()->whereKey($instance->id)->where('status', $status)
            ->where(static fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->update(array_map(static fn (mixed $value): mixed => is_array($value) ? json_encode($value) : $value, $values));
        $instance->refresh();

        if ($changed === 0) {
            $this->refuseExpired($instance);
            $key = match ($status) {
                ProcessInstance::WAITING => 'not_waiting',
                ProcessInstance::PROPOSED => 'not_proposed',
                default => 'not_paused',
            };

            throw new BusinessRuleException(__('processes.errors.'.$key), 'processes.'.$key);
        }
    }

    /** @throws AuthorizationException */
    private function authorizeControl(ProcessInstance $instance, User $user): void
    {
        if (! $this->canControl($instance, $user)) {
            throw new AuthorizationException(__('processes.errors.control'));
        }
    }

    private function drive(ProcessInstance $instance, ?User $user): ProcessInstance
    {
        $item = $this->work->start(ProcessWork::KEY, ['instance' => $instance->id], $user, $instance->app_id);
        $instance->update(['work_item_id' => $item->id]);

        return $instance;
    }

    /**
     * Treffer, die die Person sieht (Zeilenrechte der Person; die übrigen lassen sich nicht abwählen, Entscheid 1).
     *
     * @param  list<string>  $ids
     * @return list<string>
     */
    private function visible(ProcessInstance $instance, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $table = CustomTable::query()->where('name', (string) (((array) $instance->variables)['_table'] ?? ''))->first();

        if ($table === null) {
            return [];
        }

        $model = DynamicRecord::forTable($table);

        return $model->newQuery()->whereIn($model->getKeyName(), $ids)->pluck($model->getKeyName())->map(static fn (mixed $id): string => (string) $id)->all();
    }

    /**
     * Vorgaben der Parameter für den Startdialog (Name => Wert); eine Vorgabe, die sich nicht rechnen lässt, bleibt leer.
     *
     * @param  list<array<string, mixed>>  $specs
     * @return array<string, mixed>
     */
    public function defaults(array $specs): array
    {
        $moment = CarbonImmutable::now();
        $values = [];

        foreach ($specs as $spec) {
            $name = (string) ($spec['name'] ?? '');

            try {
                $values[$name] = isset($spec['default']) ? $this->expressions->constant((string) $spec['default'], (string) ($spec['type'] ?? ''), new ProcessScope, $moment) : null;
            } catch (FormulaException) {
                $values[$name] = null;
            }

            if ($values[$name] instanceof \DateTimeInterface) {
                $values[$name] = $values[$name]->format('Y-m-d');
            }

            if (($spec['type'] ?? null) === 'boolean') {
                $values[$name] = (bool) $values[$name];
            }
        }

        return $values;
    }

    /**
     * Parameter prüfen und Vorgaben einsetzen.
     *
     * Eine Person (B-272 W1) muss in der App $appId wählbar sein und die Datensätze $keys der Tabelle $table lesen
     * (PersonChoices); ein Wert mit Auswahlliste muss eine ihrer Optionen sein (ParamOptions).
     *
     * @param  list<array<string, mixed>>  $specs
     * @param  array<string, mixed>  $input
     * @param  list<int|string>  $keys
     * @return array<string, mixed>
     *
     * @throws FieldRuleException
     */
    public function params(array $specs, array $input, CarbonImmutable $moment, ?int $appId = null, ?CustomTable $table = null, array $keys = []): array
    {
        $scope = new ProcessScope;
        $values = [];

        foreach ($specs as $spec) {
            $name = (string) $spec['name'];
            $type = (string) $spec['type'];
            $value = $input[$name] ?? null;

            if (($value === null || $value === '') && isset($spec['default'])) {
                try {
                    $value = $this->expressions->constant((string) $spec['default'], $type, $scope, $moment);
                } catch (FormulaException $e) {
                    throw new FieldRuleException($e->getMessage(), 'processes.param_invalid', $name);
                }
            }

            if ($value === null || $value === '') {
                if ($spec['required'] ?? false) {
                    throw new FieldRuleException(__('processes.errors.param_required', ['name' => $name]), 'processes.param_required', $name);
                }

                $values[$name] = null;
                $scope->withParam($name, $type, null, isset($spec['table']) ? (string) $spec['table'] : null);

                continue;
            }

            $values[$name] = match ($type) {
                'date' => is_string($value) && FormulaAnalyzer::isDate(substr($value, 0, 10)) ? substr($value, 0, 10) : throw new FieldRuleException(__('processes.errors.param_type', ['name' => $name]), 'processes.param_invalid', $name),
                'number' => is_numeric($value) ? (string) $value : throw new FieldRuleException(__('processes.errors.param_type', ['name' => $name]), 'processes.param_invalid', $name),
                'boolean' => filter_var($value, FILTER_VALIDATE_BOOL) ? 1 : 0,
                ProcessFormat::RECORD_PARAM => $this->recordParam($spec, $value),
                ProcessFormat::PERSON_PARAM => $this->personParam($name, $value, $appId, $table, $keys),
                default => (string) $value,
            };

            if (($options = ParamOptions::values($spec)) !== null && ! in_array((string) $values[$name], $options, true)) {
                throw new FieldRuleException(__('processes.errors.param_option', ['name' => $name]), 'processes.param_invalid', $name);
            }

            $scope->withParam($name, $type, $values[$name], isset($spec['table']) ? (string) $spec['table'] : null);
        }

        return $values;
    }

    /**
     * Parameter „Person“ (B-272 W1): ID eines aktiven Mitglieds der App, das die Datensätze des Starts lesen darf.
     *
     * @param  list<int|string>  $keys
     *
     * @throws FieldRuleException
     */
    private function personParam(string $name, mixed $value, ?int $appId, ?CustomTable $table, array $keys): int
    {
        $id = is_int($value) || (is_string($value) && ctype_digit($value)) ? (int) $value : null;
        $person = $id === null ? null : User::query()->find($id);
        $allowed = $person !== null && ($appId === null
            ? $person->is_active
            : app(PersonChoices::class)->allows($person, $appId, $table, $keys));

        if (! $allowed) {
            throw new FieldRuleException(__('processes.errors.param_person', ['name' => $name]), 'processes.param_invalid', $name);
        }

        return (int) $id;
    }

    /**
     * Parameter „Datensatz“ (B-142 P1b.2): ein Schlüssel der Tabelle `table`, den die startende Person sieht.
     *
     * @param  array<string, mixed>  $spec
     *
     * @throws FieldRuleException
     */
    private function recordParam(array $spec, mixed $value): int|string
    {
        $name = (string) $spec['name'];
        $table = CustomTable::query()->where('name', (string) ($spec['table'] ?? ''))->first();
        $key = is_int($value) || (is_string($value) && ctype_digit($value)) ? (int) $value : (is_string($value) ? $value : null);
        $model = $table === null ? null : DynamicRecord::forTable($table);

        if ($model === null || $key === null || ! $model->newQuery()->whereKey($key)->exists()) {
            throw new FieldRuleException(__('processes.errors.param_type', ['name' => $name]), 'processes.param_invalid', $name);
        }

        return $key;
    }
}
