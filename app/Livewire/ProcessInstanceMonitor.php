<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Commands\Card;
use App\Commands\CommandRegistry;
use App\Commands\FieldRuleException;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\Ui\DynamicValueFormatter;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\MyTasks\MyTaskResource;
use App\Filament\Resources\ProcessDefinitions\Tables\ProcessDefinitionsTable;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Resources\WorkItems\WorkItemResource;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessInstance;
use App\Models\Report;
use App\Models\User;
use App\Processes\AdHocActor;
use App\Processes\HumanTasks;
use App\Processes\ProcessExpiry;
use App\Processes\ProcessFiles;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessService;
use App\Processes\ProcessStepMessage;
use App\Processes\ProcessSummary;
use App\Support\AppLocale;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Lang;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Zustand einer Instanz (PROCESSES.md §7.7, §8.5): Fortschritt des laufenden Stücks (WorkProgress, Treiber wie bei den
 * Arbeiten), die Karte Vorschau mit Abwahl und Bestätigen sowie Abbrechen und Fortsetzen. Fragt nach, solange die
 * Instanz läuft.
 *
 * Ein Vorschlag des Assistenten (B-051 P6a.1a, Nr. 65) zeigt dazu die Zusammenfassung in Worten, das Ergebnis des
 * Probelaufs und das Formular der Freigabe: Höchstzahl der Datensätze (vorbelegt) und je heiklem Schritt ein Häkchen.
 * Die Trefferliste mit Abwahl ist dieselbe wie bei der Vorschau; die Freigabe übernimmt die Abwahl (Frage 36).
 *
 * Die Vorschau zeigt nur Treffer, die die Person sieht (Tabellen- und Zeilenrechte), die übrigen als Anzahl; abwählen
 * lassen sich nur sichtbare (Entscheid 1 zu P1a.2). Gezeigt werden die Felder aus `show` des Blocks preview.
 *
 * Abbrechen und Verwerfen fragen im Dialog von SAFT nach, nicht im Fenster des Browsers (Abnahme v0.16.0, Befund B4).
 */
class ProcessInstanceMonitor extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public const int PER_PAGE = 50;

    #[Locked]
    public int $instanceId;

    /** @var list<string> Schlüssel der abgewählten Treffer */
    public array $deselected = [];

    public int $page = 1;

    /** Höchstzahl der Datensätze für die Freigabe eines Vorschlags, vorbelegt aus dem Probelauf. */
    public ?int $maxRecords = null;

    /** Höchstzahl der E-Mails nach aussen (B-051 P6a.2b): nur bei Vorschlägen mit Versand, Vorgabe 0. */
    public ?int $maxMails = null;

    /** @var list<string> Kennungen der bestätigten heiklen Schritte */
    public array $confirmedRisky = [];

    /** „Laufzeit bis“ für die Freigabe eines vorgeschlagenen Prozesses (B-051 P6a.2a), vorbelegt mit 30 Tagen. */
    public ?string $runUntil = null;

    public function mount(int $instanceId): void
    {
        $this->instanceId = $instanceId;
        $instance = $this->instance();
        $this->authorize('view', $instance);
        $max = ((array) ($instance->limits ?? []))['max_records'] ?? null;
        $this->maxRecords = is_int($max) ? $max : null;
        $mails = ((array) ($instance->limits ?? []))['max_mails'] ?? null;
        $this->maxMails = is_int($mails) ? $mails : null;

        if ($instance->isProposed() && $instance->isProcess()) {
            $this->runUntil = AdHocActor::defaultRunUntil()->toDateString();
        }

        // Flüchtige Instanz (B-051 P6a.2a): fehlt der Person ein Recht oder ist die Laufzeit um, beim Öffnen festhalten.
        if ($instance->isOpen() && ! $instance->isHeld() && ($reason = AdHocActor::problem($instance)) !== null) {
            AdHocActor::hold($instance, $reason);
        }

        // Ohne Cron (B-223): eine abgelaufene Instanz beim Öffnen abbrechen, damit die Seite den Stand zeigt.
        if ($instance->expired()) {
            app(ProcessExpiry::class)->expire($instance);
        }

        // Ohne Cron (B-142 P3.1): einen fälligen Wartepunkt beim Öffnen wecken.
        if ($instance->wakeDue()) {
            app(ProcessService::class)->wake($instance);
        }
    }

    public function toggle(string $id): void
    {
        $this->deselected = in_array($id, $this->deselected, true)
            ? array_values(array_diff($this->deselected, [$id]))
            : [...$this->deselected, $id];
    }

    public function goTo(int $page): void
    {
        $this->page = max(1, $page);
    }

    public function confirm(ProcessService $service): void
    {
        $this->control(fn (User $user): ProcessInstance => $service->confirm($this->instance(), $this->deselected, $user));
        $this->deselected = [];
    }

    /** Vorschlag freigeben und ausführen: Grenze, Abwahl und bestätigte heikle Schritte (ProcessService::approve). */
    public function approve(ProcessService $service): void
    {
        $this->resetErrorBag();
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        try {
            $instance = $this->instance();
            $runUntil = $instance->isProcess() ? $this->runUntilDate($this->runUntil) : null;
            $limits = ['max_records' => (int) ($this->maxRecords ?? 0), ...($this->maxMails === null ? [] : ['max_mails' => (int) $this->maxMails])];
            $service->approve($instance, $user, $limits, $this->deselected, $this->confirmedRisky, $runUntil);
            $this->deselected = [];
            Notification::make()->success()->title(__($instance->isProcess() ? 'processes.ui.proposal.approved_process' : 'processes.ui.proposal.approved'))->send();
        } catch (FieldRuleException $e) {
            $this->addError(match ($e->field) {
                'run_until' => 'runUntil',
                'max_mails' => 'maxMails',
                default => 'maxRecords',
            }, $e->getMessage());
        } catch (BusinessRuleException|AuthorizationException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }

        $this->dispatch('process-changed');
    }

    public function cancelAction(): Action
    {
        return Action::make('cancel')
            ->label(__('processes.ui.actions.cancel'))
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->size('sm')
            ->requiresConfirmation()
            ->modalHeading(fn (): string => __($this->instance()->isProcess() ? 'processes.flow.cancel_heading' : 'processes.ui.actions.cancel_heading'))
            ->modalDescription(fn (): string => __($this->instance()->isProcess() ? 'processes.flow.cancel_confirm' : 'processes.ui.actions.cancel_confirm'))
            ->extraAttributes(['data-process-cancel' => true])
            ->action(fn (ProcessService $service) => $this->cancel($service));
    }

    /**
     * „Jetzt fortsetzen“ an einem Wartepunkt auf Zeit (B-142 P3.1): nur wer die Prozesse der App verwaltet; die Instanz
     * läuft weiter, als wäre die Zeit um, das Protokoll nennt das Wecken von Hand.
     */
    public function wakeAction(): Action
    {
        return Action::make('wake')
            ->label(__('processes.flow.wake'))
            ->icon('heroicon-o-forward')
            ->color('gray')
            ->size('sm')
            ->requiresConfirmation()
            ->modalHeading(fn (): string => __($this->instance()->waitsForRecord() ? 'processes.flow.wake_heading_record' : 'processes.flow.wake_heading'))
            ->modalDescription(fn (): string => ($instance = $this->instance())->waitsForRecord()
                // Wartepunkt auf einen Datensatz (B-142 P3.2): weiter, als wäre die Bedingung erfüllt.
                ? __('processes.flow.wake_confirm_record')
                : __('processes.flow.wake_confirm', ['date' => AppLocale::dateTime($instance->wake_at) ?? '–']))
            ->extraAttributes(['data-process-wake' => true])
            ->action(function (ProcessService $service): void {
                $this->control(function (User $user) use ($service): ProcessInstance {
                    $instance = $this->instance();
                    $service->wake($instance, $user);

                    return $instance;
                });
            });
    }

    /**
     * „Schritt wiederholen“ (B-142 P3.4b, Nr. 90): an einem Prozess, der an einem Fehler in einem Schritt oder an einem
     * gescheiterten Unterprozess fehlgeschlagen ist. Das gescheiterte Stück läuft ab dem letzten Wartepunkt noch einmal.
     */
    public function retryAction(): Action
    {
        return Action::make('retry')
            ->label(__('processes.flow.retry'))
            ->icon('heroicon-o-arrow-path')
            ->color('primary')
            ->size('sm')
            ->requiresConfirmation()
            ->modalHeading(__('processes.flow.retry_heading'))
            ->modalDescription(__('processes.flow.retry_confirm'))
            ->extraAttributes(['data-process-retry' => true])
            ->action(function (ProcessService $service): void {
                $this->control(fn (User $user): ProcessInstance => $service->retry($this->instance(), $user));
            });
    }

    /**
     * „Laufzeit verlängern“ bzw. „Fortführen“ (B-051 P6a.2a): nur die Person einer freigegebenen flüchtigen Instanz; ein
     * Halt wegen Laufzeit oder Recht hebt sich damit auf (ProcessService::extend()).
     */
    public function extendAction(): Action
    {
        $held = fn (): bool => $this->instance()->isHeld();

        return Action::make('extend')
            ->label(fn (): string => __($held() ? 'processes.ui.extend.action_held' : 'processes.ui.extend.action'))
            ->icon(fn (): string => $held() ? 'heroicon-o-play' : 'heroicon-o-calendar-days')
            ->color(fn (): string => $held() ? 'primary' : 'gray')
            ->size('sm')
            ->modalHeading(fn (): string => __($held() ? 'processes.ui.extend.heading_held' : 'processes.ui.extend.heading'))
            ->modalDescription(__('processes.ui.extend.description'))
            ->schema([
                DatePicker::make('until')
                    ->label(__('processes.ui.extend.field'))
                    ->helperText(__('processes.ui.extend.help', ['days' => AdHocActor::MAX_DAYS]))
                    ->required()
                    ->native(false)
                    ->default(AdHocActor::defaultRunUntil()->toDateString())
                    ->minDate(CarbonImmutable::tomorrow())
                    ->maxDate(AdHocActor::defaultRunUntil()),
            ])
            ->extraAttributes(['data-process-extend' => true])
            ->action(function (array $data, ProcessService $service): void {
                $wasHeld = $this->instance()->isHeld();
                $this->control(function (User $user) use ($service, $data): ProcessInstance {
                    return $service->extend($this->instance(), $user, $this->runUntilDate((string) ($data['until'] ?? '')) ?? CarbonImmutable::now());
                });

                if (! $this->instance()->isHeld()) {
                    Notification::make()->success()->title(__($wasHeld ? 'processes.ui.extend.done_held' : 'processes.ui.extend.done'))->send();
                }
            });
    }

    /** Ende des gewählten Tages; null, wenn kein Datum. */
    private function runUntilDate(?string $date): ?CarbonImmutable
    {
        if (blank($date)) {
            return null;
        }

        try {
            return CarbonImmutable::parse((string) $date)->endOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    public function rejectAction(): Action
    {
        return Action::make('reject')
            ->label(__('processes.ui.proposal.reject'))
            ->icon('heroicon-o-x-mark')
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading(__('processes.ui.proposal.reject_heading'))
            ->modalDescription(__('processes.ui.proposal.reject_confirm'))
            ->extraAttributes(['data-proposal-reject' => true])
            ->action(fn (ProcessService $service) => $this->reject($service));
    }

    public function reject(ProcessService $service): void
    {
        $this->control(fn (User $user): ProcessInstance => $service->reject($this->instance(), $user));
    }

    public function pause(ProcessService $service): void
    {
        $this->control(fn (User $user): ProcessInstance => $service->pause($this->instance(), $user));
    }

    public function cancel(ProcessService $service): void
    {
        $this->control(fn (User $user): ProcessInstance => $service->cancel($this->instance(), $user));
    }

    public function resume(ProcessService $service): void
    {
        $this->control(fn (User $user): ProcessInstance => $service->resume($this->instance(), $user));
    }

    /** @param  \Closure(User): ProcessInstance  $action */
    private function control(\Closure $action): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        try {
            $action($user);
        } catch (BusinessRuleException|AuthorizationException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }

        $this->dispatch('process-changed');
    }

    private function instance(): ProcessInstance
    {
        return ProcessInstance::query()->with(['process_version', 'work_item'])->findOrFail($this->instanceId);
    }

    public function render(): View
    {
        $instance = $this->instance();
        $user = Auth::user();
        $canControl = $user instanceof User && $user->can('update', $instance);
        $retry = $instance->retryProblem();
        $table = $instance->hitTable() === null ? null : app(CustomTableLookup::class)->byName($instance->hitTable());
        $proposed = $instance->isProposed();
        $preview = ($instance->status === ProcessInstance::WAITING || $proposed) && $table !== null ? $this->preview($instance, $table) : null;
        $card = $table === null ? null : Card::preview(__('processes.ui.preview.title'), $table->name, $this->selectWhere($instance), $instance->uuid);

        return view('livewire.process-instance-monitor', [
            'instance' => $instance,
            // Festgehalten (B-225): eigener Zustand, Bestätigen und Fortsetzen erst nach neuer Freigabe.
            'statusKey' => $instance->isHeld() || $instance->waitsAtWaitPoint() ? $instance->displayStatus(true) : $instance->status,
            'color' => ProcessDefinitionsTable::color($instance->isHeld() ? ProcessInstance::HELD : ($instance->waitsAtWaitPoint() ? ProcessInstance::WAITING_TIME : $instance->status)),
            // Prozess (B-142 P3.1): Wartepunkt auf Zeit mit Weckzeit, „Jetzt fortsetzen“ für die Verwaltung, keine Zähler.
            'isProcess' => $instance->isProcess(),
            'wakeAt' => $instance->waitsForTime() && ! $instance->waitsForRecord() && ! $instance->waitsForTask() && ! $instance->waitsForCall() ? AppLocale::dateTime($instance->wake_at) : null,
            // Unterprozess (B-142 P3.4a): auf welchen, mit Link für alle, die ihn sehen.
            'waitCall' => ($callee = $instance->waitingCall()) === null ? null : [
                'text' => __('processes.flow.waiting_call', ['name' => $callee->displayName()]),
                'url' => $user instanceof User && $user->can('view', $callee) ? ProcessInstanceResource::getUrl('view', ['record' => $callee]) : null,
            ],
            // Arbeit (B-142 P4.3): welche, mit Link für alle, die sie sehen.
            'waitWork' => ($work = $instance->waitingWork()) === null ? null : [
                'text' => __('processes.flow.waiting_work', ['work' => $work->typeLabel()]),
                'url' => $user instanceof User && $user->can('view', $work) ? WorkItemResource::getUrl('view', ['record' => $work], panel: 'admin') : null,
            ],
            // Aufgabe für Menschen (B-142 P3.3): welche, an wen, bis wann; Link für alle, die sie sehen.
            'waitTask' => ($task = $instance->waitingTask()) === null ? null : [
                'text' => __($task->due_at === null ? 'processes.flow.waiting_task' : 'processes.flow.waiting_task_until', [
                    'title' => $task->displayTitle(),
                    'date' => AppLocale::dateTime($task->due_at) ?? '–',
                ]),
                'url' => $user instanceof User && app(HumanTasks::class)->canSee($user, $task) ? MyTaskResource::getUrl('view', ['record' => $task]) : null,
            ],
            // Wartepunkt auf einen Datensatz (B-142 P3.2): worauf, und bis wann längstens.
            'waitRecord' => $instance->waitsForRecord() ? __($instance->wake_at === null ? 'processes.flow.waiting_record' : 'processes.flow.waiting_record_until', [
                'record' => ProcessInstanceResource::waitLabel($instance) ?? '–',
                'date' => AppLocale::dateTime($instance->wake_at) ?? '–',
            ]) : null,
            'canWake' => $instance->waitsAtWaitPoint() && ! $instance->waitsForTask() && ! $instance->waitsForCall() && ! $instance->waitsForWork() && ! $instance->isHeld() && $user instanceof User && ProcessPermissions::canManage($user, $instance->app_id),
            'held' => $instance->isHeld(),
            // Flüchtige Instanz (B-051 P6a.2a): Grund des Halts, Laufzeit und „Laufzeit verlängern“ für ihre Person.
            'heldAdHoc' => $instance->isHeld() && $instance->isAdHoc() ? __('processes.approval.'.$instance->approval_hold) : null,
            'runUntilText' => $instance->run_until !== null && $instance->isOpen() ? AppLocale::dateTime($instance->run_until) : null,
            'canExtend' => $user instanceof User && $user->id === $instance->user_id && $instance->isAdHoc() && $instance->isProcess() && $instance->isOpen() && $instance->approved_at !== null,
            'canRetry' => $retry === null && $user instanceof User && $user->can('retry', $instance),
            // Am Unterprozess, auf den der Aufrufer gewartet hat: Wiederholt wird am Aufrufer.
            'retryAtCaller' => $retry === 'at_caller' && ($caller = $instance->caller) !== null && $user instanceof User && $user->can('view', $caller)
                ? ProcessInstanceResource::getUrl('view', ['record' => $caller]) : null,
            'canControl' => $canControl,
            'canCancel' => $user instanceof User && $user->can('cancel', $instance),
            'canResume' => $canControl && $instance->status === ProcessInstance::PAUSED && ! $instance->stoppedByLimit() && ! $instance->isHeld(),
            'canPause' => $user instanceof User && $user->can('cancel', $instance) && $instance->status === ProcessInstance::RUNNING,
            'proposal' => $proposed ? $this->proposal($instance, $table) : null,
            'limitPaused' => $instance->stoppedByLimit(),
            'expires' => ($instance->isOpen() || $proposed) && $instance->expires_at !== null ? AppLocale::dateTime($instance->expires_at) : null,
            'workId' => $instance->work_item_id,
            'waitWorkId' => $work !== null && $user instanceof User && $user->can('view', $work) ? $work->id : null,
            'counters' => $instance->counter(),
            'preview' => $preview,
            'dataUrl' => $card?->url(),
            'files' => $user instanceof User && $user->can('download', $instance) ? $this->files($instance) : [],
        ]);
    }

    /**
     * Angaben zum Vorschlag: Zusammenfassung, Probelauf, Warnungen der Prüfung, heikle Schritte.
     *
     * @return array{lines: list<array{depth: int, text: string, detail?: string}>, trial: array<string, mixed>, errors: list<array{text: string, code: string, count: int}>, warnings: list<array<string, mixed>>, risky: list<array{id: string, command: string, text: string}>}
     */
    private function proposal(ProcessInstance $instance, ?CustomTable $table): array
    {
        $proposal = (array) ($instance->proposal ?? []);
        $trial = (array) ($proposal['trial'] ?? []);
        $steps = (array) ($instance->document()['steps'] ?? []);

        return [
            'lines' => app(ProcessSummary::class)->lines($instance->document(), manualStart: false),
            'trial' => $trial,
            'errors' => array_values(array_map(static fn (array $error): array => [
                'text' => ProcessStepMessage::for((string) ($error['code'] ?? ''), isset($error['field']) ? (string) $error['field'] : null, $table) ?? (string) ($error['code'] ?? ''),
                'code' => (string) ($error['code'] ?? ''),
                'count' => (int) ($error['count'] ?? 0),
            ], array_filter((array) ($trial['errors'] ?? []), 'is_array'))),
            'warnings' => array_values(array_filter((array) (((array) ($proposal['validation'] ?? []))['warnings'] ?? []), 'is_array')),
            'risky' => array_values(array_map(static fn (array $step): array => [
                'id' => (string) ($step['id'] ?? ''),
                'command' => (string) ($step['command'] ?? ''),
                'text' => self::riskyText((string) ($step['id'] ?? ''), (string) ($step['command'] ?? ''), self::block($steps, (string) ($step['id'] ?? ''), (string) ($step['command'] ?? ''))),
            ], array_filter((array) ($proposal['risky'] ?? []), 'is_array'))),
            // Versand und Dateien aus dem Probelauf (B-051 P6a.2b): gezählt, nichts versandt, nichts behalten.
            'sends' => ProcessFormat::sends($steps),
            'mails' => (int) ($trial['mails'] ?? 0),
            'files' => array_values(array_map(static fn (array $file): array => [
                'block' => (string) ($file['block'] ?? ''),
                'text' => trans_choice('processes.ui.proposal.trial_file_'.(($file['kind'] ?? '') === ProcessFiles::EXPORT ? 'export' : 'report'), (int) ($file['count'] ?? 0), ['name' => (string) ($file['name'] ?? ''), 'count' => (int) ($file['count'] ?? 0)]),
            ], array_filter((array) ($trial['files'] ?? []), 'is_array'))),
        ];
    }

    /**
     * Block mit der Kennung $id und dem Befehl $command, in jeder Tiefe.
     *
     * @param  array<mixed>  $steps
     * @return array<string, mixed>
     */
    private static function block(array $steps, string $id, string $command): array
    {
        foreach (ProcessFormat::blocksOf($steps, $command) as $block) {
            if ((string) ($block['id'] ?? '') === $id) {
                return $block;
            }
        }

        return [];
    }

    /**
     * Satz zu einem heiklen Schritt: eigener Text für Löschen und Ändern per Bedingung; für Versand und Auswertungen
     * (B-051 P6a.2b) mit Betreff, Empfängern, Vorlage bzw. Auswertung; sonst die Bezeichnung des Befehls.
     *
     * @param  array<string, mixed>  $block
     */
    private static function riskyText(string $id, string $command, array $block = []): string
    {
        if ($command === ProcessFormat::MAIL) {
            return __('processes.ui.proposal.risky_mail', ['step' => $id, 'subject' => self::localized($block['subject'] ?? ''), 'to' => self::recipients((array) ($block['to'] ?? []))]);
        }

        if ($command === ProcessFormat::DOCUMENT && ($block['send'] ?? false) === true) {
            return __('processes.ui.proposal.risky_document_send', ['step' => $id, 'template' => (string) ($block['template'] ?? '')]);
        }

        if (in_array($command, [ProcessFormat::REPORT_UPDATE, ProcessFormat::REPORT_DELETE], true)) {
            $name = Report::query()->keyed((string) ($block['report'] ?? ''))->value('name') ?? (string) ($block['report'] ?? '');

            return __($command === ProcessFormat::REPORT_UPDATE ? 'processes.ui.proposal.risky_report_update' : 'processes.ui.proposal.risky_report_delete', ['step' => $id, 'report' => $name]);
        }

        $key = 'processes.ui.proposal.risky_commands.'.str_replace('.', '_', $command);

        if (Lang::has($key)) {
            return __('processes.ui.proposal.risky_step', ['step' => $id, 'command' => __($key)]);
        }

        $registry = app(CommandRegistry::class);

        return __('processes.ui.proposal.risky_step_command', ['step' => $id, 'command' => $registry->has($command) ? $registry->get($command)->label() : $command]);
    }

    /** Text in der Sprache der Seite, sonst der erste. */
    private static function localized(mixed $text): string
    {
        if (is_array($text)) {
            return (string) ($text[app()->getLocale()] ?? reset($text) ?: '');
        }

        return (string) $text;
    }

    /**
     * Empfänger einer E-Mail in Worten: Sie, Personen aus einem Feld, Adressen aus einem Feld.
     *
     * @param  array<string, mixed>  $to
     */
    private static function recipients(array $to): string
    {
        $parts = [];

        if (($to['starter'] ?? false) === true) {
            $parts[] = __('processes.ui.proposal.mail_to_you');
        }

        if (is_string($to['user'] ?? null)) {
            $parts[] = __('processes.ui.proposal.mail_to_user', ['field' => $to['user']]);
        }

        if (is_string($to['address'] ?? null)) {
            $parts[] = __('processes.ui.proposal.mail_to_address', ['field' => trim((string) preg_replace('/\{\{\s*|\s*\}\}/', '', $to['address']))]);
        }

        return implode(', ', $parts);
    }

    /**
     * Sammeldateien der Instanz (B-142 P1b.2) und Ergebnisse von Auswertungen (P4.2), solange es sie gibt.
     *
     * @return list<array{name: string, count: int, report: bool, url: string}>
     */
    private function files(ProcessInstance $instance): array
    {
        $files = [];

        foreach (array_values((array) ($instance->files ?? [])) as $index => $entry) {
            if (is_array($entry) && ProcessFiles::file($instance, $index) !== null) {
                $files[] = ['name' => (string) $entry['name'], 'count' => (int) ($entry['count'] ?? 0), 'report' => in_array($entry['kind'] ?? null, [ProcessFiles::REPORT, ProcessFiles::EXPORT], true), 'url' => route('processes.file', ['uuid' => $instance->uuid, 'index' => $index])];
            }
        }

        return $files;
    }

    /**
     * Sichtbare Treffer dieser Seite in der Reihenfolge der Auswahl.
     *
     * @return array{fields: list<CustomField>, rows: list<array{id: string, values: list<string|null>}>, visible: int, hidden: int, total: int, pages: int}
     */
    private function preview(ProcessInstance $instance, CustomTable $table): array
    {
        $order = array_map('strval', array_keys($instance->hitVersions()));
        $model = DynamicRecord::forTable($table);
        $key = $model->getKeyName();
        $visible = [];
        // Ohne Leserecht auf die Tabelle keine Zeilen, auch wenn die Person die Instanz sehen darf (Abnahme v0.16.0, Befund B6).
        $readable = auth()->user()?->can(DataPermissions::name($table->name, 'view')) ?? false;

        // Im Namen der Person (Zeilenrechte): nur Schlüssel, in Stücken unter der Grenze der Parameter je Abfrage.
        foreach ($readable ? array_chunk($order, 1000) : [] as $chunk) {
            foreach ($model->newQuery()->whereIn($key, $chunk)->pluck($key) as $id) {
                $visible[(string) $id] = true;
            }
        }

        $ids = array_values(array_filter($order, static fn (string $id): bool => isset($visible[$id])));
        $pages = max(1, (int) ceil(count($ids) / self::PER_PAGE));
        $this->page = min($this->page, $pages);
        $pageIds = array_slice($ids, ($this->page - 1) * self::PER_PAGE, self::PER_PAGE);
        $records = $pageIds === [] ? collect() : $model->newQuery()->whereIn($key, $pageIds)->get()->keyBy(static fn (DynamicRecord $record): string => (string) $record->getKey());
        $fields = $this->previewFields($instance, $table);

        return [
            'fields' => $fields,
            'rows' => array_values(array_filter(array_map(static fn (string $id): ?array => isset($records[$id]) ? [
                'id' => $id,
                'values' => array_map(static fn (CustomField $field): ?string => DynamicValueFormatter::display($field, $records[$id]), $fields),
            ] : null, $pageIds))),
            'visible' => count($ids),
            // Für die Person, die ansieht: alle Treffer, die sie nicht lesen darf; verarbeitet werden sie trotzdem.
            'hidden' => count($order) - count($ids),
            'total' => count($order),
            'pages' => $pages,
        ];
    }

    /** @return list<CustomField> Felder aus `show`, sonst die ersten drei der Tabelle */
    private function previewFields(ProcessInstance $instance, CustomTable $table): array
    {
        $show = [];

        foreach ((array) ($instance->document()['steps'] ?? []) as $block) {
            if (is_array($block) && ($block['block'] ?? null) === ProcessFormat::PREVIEW) {
                $show = array_values(array_filter((array) ($block['show'] ?? []), 'is_string'));
            }
        }

        $fields = $table->fields->keyBy('name');
        $chosen = array_values(array_filter(array_map(static fn (string $name): ?CustomField => $fields->get($name), $show)));

        return $chosen !== [] ? $chosen : $table->fields->take(3)->values()->all();
    }

    private function selectWhere(ProcessInstance $instance): string
    {
        foreach ((array) ($instance->document()['steps'] ?? []) as $block) {
            if (is_array($block) && ($block['block'] ?? null) === ProcessFormat::SELECT) {
                return (string) ($block['where'] ?? '');
            }
        }

        return '';
    }
}
