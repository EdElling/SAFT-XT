<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\AppModelProfile;
use App\Ai\Agent\DesignStepProfile;
use App\Ai\AiConfig;
use App\Ai\AiUsage;
use App\Ai\Design\AutomationStep;
use App\Ai\Design\DesignSteps;
use App\Ai\Design\MenusStep;
use App\Ai\Design\RolesStep;
use App\Ai\Design\TemplatesStep;
use App\Ai\FormAssistant\AppModelAssistant;
use App\Ai\FormAssistant\AppPartAssistant;
use App\Ai\FormAssistant\FormAssistantTurn;
use App\Ai\Proposals\AppModelProposal;
use App\Ai\Proposals\AppPartProposal;
use App\Apps\AppPermissions;
use App\Apps\Concept\AppConcepts;
use App\Apps\Concept\ConceptImporter;
use App\Apps\Definition\AppDefinition;
use App\Apps\Definition\DefinitionGraph;
use App\Apps\TestData\TestDataPlanner;
use App\Apps\TestData\TestDataService;
use App\Apps\Update\ChangeStep;
use App\Documentation\Documentation;
use App\DynamicData\Schema\FieldType;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\ChatsWithAssistant;
use App\Filament\Resources\Apps\AppResource;
use App\Filament\Resources\DocumentTemplates\DocumentTemplateResource;
use App\Livewire\WorkProgress;
use App\Models\App;
use App\Models\AppConcept;
use App\Models\AssistantMessage;
use App\Models\AssistantSession;
use App\Models\DocumentTemplate;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\ProcessFormat;
use App\Support\AppLocale;
use App\Work\Types\AppModelApplyWork;
use App\Work\WorkRunner;
use App\Work\WorkService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use LogicException;

/**
 * App gestalten (B-051 P6b.1a, APPS.md §7.1, ARCHITECTURE Nr. 51): oberste Ebene des Assistenten · Gestalten. Für eine
 * bestehende App (`?app=`) oder eine neue: Schrittübersicht, Fachkonzept in Fassungen, Vorschau des Entwurfs bzw. der
 * Änderungsplan, das Gespräch im Andockfenster (Nr. 67). Jede Runde ist Arbeit mit der Werkzeugschleife (Nr. 57), das
 * Fenster fragt nach. Den eingefrorenen Vorschlag wendet die Person an: „App erzeugen“ bzw. „Ergänzungen anwenden“, als
 * Arbeit (übersetzen, dann installieren bzw. ergänzen). Ersetzt den KI-App-Designer in einer Antwort (Etappe 7a).
 */
class AppDesignPage extends Page
{
    use ChatsWithAssistant;

    protected static ?string $slug = 'app-design';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.app-design';

    /** Bestehende App, die ergänzt wird; null = neue App. */
    #[Url]
    public ?int $app = null;

    /** Gewählter Schritt (B-051 P6b.1b, Nr. 71, Punkt 1): `datamodel` oder ein Schritt aus DesignSteps. */
    #[Url]
    public string $step = AppModelProfile::STEP;

    /** Offene Arbeit „Datenmodell anwenden“, die die Seite abfragt. */
    public ?int $applyWorkId = null;

    /**
     * Schritt „Testdaten“ (B-241, Nr. 75): je Tabelle gewählt und Anzahl.
     *
     * @var array<string, array{on: bool, count: int}>
     */
    public array $testData = [];

    /** Hinweis an die KI im Schritt „Testdaten“. */
    public string $testDataHint = '';

    /** Offene Arbeit „Testdaten erzeugen“ bzw. „entfernen“, die die Seite abfragt. */
    public ?int $testDataWorkId = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->can('apps.design') || AppPermissions::anywhere($user, AgentMode::Design->permission()));
    }

    public function getTitle(): string
    {
        return $this->record() === null ? __('app_design.title_new') : __('app_design.title', ['app' => $this->record()->getTranslation('name', app()->getLocale())]);
    }

    public function getBreadcrumbs(): array
    {
        return [AppResource::getUrl() => AppResource::getPluralModelLabel(), $this->getTitle()];
    }

    public function mount(): void
    {
        $user = $this->user();
        abort_unless($this->app === null ? $user->can('apps.design') : AppPermissions::can($user, AgentMode::Design->permission(), $this->app), 403);
        abort_if($this->app !== null && $this->record() === null, 404);

        // Die Schritte nach dem Datenmodell gehen nur an einer erzeugten App.
        if (! $this->isPart() && ! $this->isTestData() && $this->step !== AppModelProfile::STEP) {
            $this->step = AppModelProfile::STEP;
        }

        if ($this->isTestData()) {
            $this->loadTestData();
        }

        $this->loadAssistant();
        $session = $this->currentSession();
        $this->applyWorkId = $session === null ? null : WorkItem::query()->where('type', AppModelApplyWork::KEY)->whereIn('status', WorkItem::OPEN)
            ->where('user_id', $user->id)->where('parameters->session_id', $session->id)->value('id');
    }

    // --- Andockfenster (ChatsWithAssistant mit Werkzeugschleife wie AssistsProcessDefinition) -------------------------

    protected function assistantName(): string
    {
        return $this->isPart() ? 'app_design_'.$this->step : 'app_model';
    }

    protected function assistantSubject(): ?int
    {
        return $this->app;
    }

    protected function assistantAvailable(): bool
    {
        // Testdaten: ein Formular, kein Gespräch (Nr. 75).
        if ($this->isTestData()) {
            return false;
        }

        return $this->isPart()
            ? $this->partAssistant()->availableFor(auth()->user(), $this->app, $this->step)
            : $this->modelAssistant()->availableFor(auth()->user(), $this->app);
    }

    protected function assistantTurn(User $user, string $prompt, array $history): FormAssistantTurn
    {
        throw new LogicException('Die Runde des Assistenten · Gestalten ist Arbeit (askAssistant).');
    }

    protected function assistantTexts(): array
    {
        $user = auth()->user();

        return [
            'title' => __('app_design.assistant.title'),
            'intro' => __(match (true) {
                $this->isPart() => 'app_design.assistant.intro_'.$this->step,
                $this->app === null => 'app_design.assistant.intro_new',
                default => 'app_design.assistant.intro_extend',
            }),
            'placeholder' => __(match (true) {
                $this->isPart() => 'app_design.assistant.placeholder_'.$this->step,
                $this->app === null => 'app_design.assistant.placeholder_new',
                default => 'app_design.assistant.placeholder_extend',
            }),
            'placeholder_followup' => __('app_design.assistant.placeholder_followup'),
            'privacy' => __('app_design.assistant.privacy', ['provider' => app(AiConfig::class)->providerLabel()]),
            'remaining' => $user instanceof User ? AiUsage::remainingToday($user) : 0,
        ];
    }

    protected function loadAssistant(): void
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $this->assistantAvailable()) {
            return;
        }

        if ($this->isPart()) {
            $this->assistantSessionId = $this->partAssistant()->latest($user, (int) $this->app, $this->step)?->id;
        } elseif ($this->app === null) {
            // Neue App: ein leeres Gespräch; frühere Entwürfe öffnet die Liste „Entwürfe“. Nur ein Entwurf, für den noch
            // eine Antwort oder das Anwenden läuft, bleibt offen, damit der Fortschritt nach dem Neuladen sichtbar ist.
            $latest = $this->modelAssistant()->latest($user, null);
            $busy = $latest !== null && ($this->modelAssistant()->openWork($latest) !== null
                || WorkItem::query()->where('type', AppModelApplyWork::KEY)->whereIn('status', WorkItem::OPEN)
                    ->where('user_id', $user->id)->where('parameters->session_id', $latest->id)->exists());
            $this->assistantSessionId = $busy ? $latest->id : null;
        } else {
            $this->assistantSessionId = $this->modelAssistant()->latest($user, $this->app)?->id;
        }

        $this->assistantAwaitsAnswer = $this->lastKind() === AssistantMessage::QUESTION;
    }

    public function askAssistant(): void
    {
        $this->sendModelQuestion($this->assistantPrompt);
    }

    public function confirmAssistant(): void
    {
        if ($this->assistantAwaitsAnswer) {
            $this->sendModelQuestion('');
        }
    }

    /** Alle 2 s, solange die Runde läuft: die Arbeit ein Zeitbudget lang treiben. */
    public function pollAssistant(WorkRunner $runner): void
    {
        $session = $this->currentSession();
        $item = $session === null ? null : $this->openTurn($session);

        if ($item !== null && $item->user_id === auth()->id() && ! WorkService::queueDriver()) {
            $runner->advance($item, WorkProgress::budget(), interactive: true);
        }

        $this->assistantAwaitsAnswer = $this->lastKind() === AssistantMessage::QUESTION;
    }

    /** Einen anderen Schritt zeigen (Schrittliste); sein letztes Gespräch lädt mit. */
    public function openStep(string $step): void
    {
        if ($step !== AppModelProfile::STEP && ($this->app === null || ! (DesignSteps::has($step) || $step === TestDataService::STEP))) {
            return;
        }

        $this->step = $step;

        if ($this->isTestData()) {
            $this->resetAssistant();
            $this->applyWorkId = null;
            $this->loadTestData();

            return;
        }

        $this->resetAssistant();
        $this->loadAssistant();
        $session = $this->currentSession();
        $this->applyWorkId = $session === null ? null : WorkItem::query()->where('type', AppModelApplyWork::KEY)->whereIn('status', WorkItem::OPEN)
            ->where('user_id', $this->user()->id)->where('parameters->session_id', $session->id)->value('id');
    }

    /** „Übernehmen“ im Fenster öffnet den Dialog „App erzeugen“ bzw. „Ergänzungen anwenden“. */
    public function applyAssistant(): void
    {
        $this->mountAction('applyModel');
    }

    /** „Neues Gespräch“: ein neuer Entwurf; der bisherige bleibt (neue App: in der Liste der Entwürfe). */
    public function resetAssistant(): void
    {
        $this->assistantSessionId = null;
        $this->assistantPrompt = '';
        $this->assistantError = null;
        $this->assistantAwaitsAnswer = false;
    }

    /** Einen anderen Entwurf einer neuen App öffnen. */
    public function openDraft(int $id): void
    {
        $session = $this->modelAssistant()->find($this->user(), $id);

        if ($session !== null && $session->app_id === null) {
            $this->assistantSessionId = $session->id;
            $this->assistantError = null;
            $this->assistantAwaitsAnswer = $this->lastKind() === AssistantMessage::QUESTION;
        }
    }

    public function deleteDraftAction(): Action
    {
        return Action::make('deleteDraft')
            ->label(__('app_design.drafts.delete'))
            ->tooltip(__('app_design.drafts.delete'))
            ->iconButton()
            ->icon('heroicon-m-trash')
            ->color('gray')
            ->size('xs')
            ->requiresConfirmation()
            ->modalHeading(__('app_design.drafts.delete_heading'))
            ->modalDescription(__('app_design.drafts.delete_confirm'))
            ->modalIconColor('danger')
            ->modalSubmitAction(fn (Action $action): Action => $action->color('danger'))
            ->extraAttributes(fn (array $arguments): array => ['data-design-draft-delete' => $arguments['id'] ?? null])
            ->action(fn (array $arguments) => $this->deleteDraft((int) ($arguments['id'] ?? 0)));
    }

    private function deleteDraft(int $id): void
    {
        $session = $this->modelAssistant()->find($this->user(), $id);

        if ($session === null || $session->app_id !== null || $this->modelAssistant()->openWork($session) !== null) {
            return;
        }

        foreach (AppConcept::query()->where('assistant_session_id', $session->id)->whereNull('app_id')->get() as $concept) {
            if ($concept->source_path !== null) {
                Storage::disk('local')->delete($concept->source_path);
            }

            $concept->delete();
        }

        $session->delete();

        if ($this->assistantSessionId === $id) {
            $this->resetAssistant();
        }
    }

    /** @return array<string, mixed> Daten für resources/views/filament/assistant/dock.blade.php */
    public function assistantView(): array
    {
        $user = auth()->user();
        $available = $user instanceof User && $this->assistantAvailable();
        $session = $available ? $this->currentSession() : null;
        $entries = $this->modelAssistant()->entries($session);
        $working = $session !== null && $this->openTurn($session) !== null;
        $pending = null;

        if (! $working && $this->pendingProposal($session)) {
            $pending = array_key_last(array_filter($entries, static fn (array $entry): bool => $entry['role'] === 'assistant' && $entry['kind'] === AssistantMessage::ANSWER));

            if ($pending !== null) {
                $entries[$pending]['meta']['lines'] = $this->proposalLines($session);
            }
        }

        return [
            'available' => $available,
            'name' => $this->assistantName(),
            'entries' => $entries,
            'awaits' => $this->assistantAwaitsAnswer && ! $working,
            'undo' => false,
            'pending' => $pending,
            'apply' => $this->applyLabel(),
            'error' => $this->assistantError,
            'texts' => $available ? $this->assistantTexts() : [],
            'working' => $working,
            'working_text' => __($this->isPart() ? 'app_design.assistant.working_'.$this->step : 'app_design.assistant.working'),
            'submit' => match (true) {
                $this->assistantAwaitsAnswer => __('assistant.chat.answer'),
                $entries === [] => __('assistant.submit'),
                default => __('assistant.submit_followup'),
            },
            'open' => true,
        ];
    }

    private function sendModelQuestion(string $prompt): void
    {
        $user = $this->user();
        abort_unless($this->assistantAvailable(), 403);
        $this->assistantError = null;
        $prompt = trim($prompt);

        if ($prompt === '' && $this->assistantAwaitsAnswer) {
            $prompt = $this->assistantEmptyAnswer();
        }

        try {
            $session = $this->isPart()
                ? $this->partAssistant()->ask($user, $this->currentSession(), (int) $this->app, $this->step, $prompt)
                : $this->modelAssistant()->ask($user, $this->modelSession(), $this->app, $prompt);
        } catch (BusinessRuleException $e) {
            $this->assistantError = $e->getMessage();

            return;
        }

        $this->assistantSessionId = $session->id;
        $this->assistantPrompt = '';
        $this->assistantAwaitsAnswer = false;
    }

    /** @return list<string> Zeilen von SAFT unter dem Vorschlag: was entsteht bzw. was der Plan tut */
    private function proposalLines(?AssistantSession $session): array
    {
        if ($this->isPart()) {
            return [DesignSteps::get($this->step)->summary(AppPartProposal::items($session))];
        }

        $model = AppModelProposal::draft($session);
        $tables = count(array_filter((array) ($model['tables'] ?? []), 'is_array'));
        $fields = array_sum(array_map(static fn (mixed $t): int => count((array) ($t['fields'] ?? [])), (array) ($model['tables'] ?? [])))
            + array_sum(array_map(static fn (mixed $f): int => count((array) $f), (array) ($model['fields'] ?? [])));

        return [trans_choice('app_design.lines.tables', $tables, ['count' => $tables]).', '.trans_choice('app_design.lines.fields', $fields, ['count' => $fields])];
    }

    // --- Kopfzeile: Fachkonzept, Anwenden, neuer Entwurf -----------------------------------------------------------

    protected function getHeaderActions(): array
    {
        return [
            $this->assistantToggleAction(),
            $this->conceptAction(),
            $this->applyModelAction(),
        ];
    }

    /** Fachkonzept bildschirmfüllend lesen (Knopf „Vergrössern“ auf der Karte). */
    public function conceptViewAction(): Action
    {
        return Action::make('conceptView')
            ->label(__('app_design.concept.enlarge'))
            ->icon(Heroicon::OutlinedArrowsPointingOut)
            ->link()
            ->size('sm')
            ->visible(fn (): bool => $this->concept() !== null)
            ->modalHeading(__('app_design.concept.title'))
            ->modalDescription(function (): string {
                $concept = $this->concept();

                return $concept === null ? '' : __('app_design.concept.version', ['version' => $concept->version, 'date' => $concept->created_at?->format('d.m.Y H:i'), 'person' => $concept->user->name ?? '–']);
            })
            ->modalWidth('screen')
            ->modalContent(fn () => view('filament.partials.concept-view', ['html' => Documentation::markdown((string) $this->concept()?->content)]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('app_design.concept.close'))
            ->extraAttributes(['data-design-concept-enlarge' => true]);
    }

    public function conceptAction(): Action
    {
        return Action::make('concept')
            ->label(fn (): string => $this->concept() === null ? __('app_design.concept.add') : __('app_design.concept.replace'))
            ->icon(Heroicon::OutlinedDocumentText)
            ->color('gray')
            ->visible(fn (): bool => app(AppConcepts::class)->canEdit($this->user(), $this->record(), $this->modelSession()) || ($this->app === null && $this->user()->can('apps.design')))
            ->modalHeading(__('app_design.concept.heading'))
            ->modalDescription(__('app_design.concept.help', ['max' => number_format(AppConcepts::MAX_CHARS, 0, '.', "'")]))
            ->modalWidth('7xl')
            ->fillForm(fn (): array => ['content' => (string) $this->concept()?->content])
            ->schema([
                FileUpload::make('file')
                    ->label(__('app_design.concept.file'))
                    ->helperText(__('app_design.concept.file_help'))
                    ->storeFiles(false)
                    ->maxSize(10240)
                    ->rules(['extensions:'.implode(',', ConceptImporter::EXTENSIONS)])
                    ->live()
                    ->afterStateUpdated(function (mixed $state, Set $set): void {
                        $file = is_array($state) ? reset($state) : $state;

                        if (! $file instanceof TemporaryUploadedFile) {
                            return;
                        }

                        try {
                            $set('content', app(ConceptImporter::class)->toMarkdown($file->getRealPath(), $file->getClientOriginalName()));
                        } catch (BusinessRuleException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    })
                    ->extraAttributes(['data-design-concept-file' => true]),
                Textarea::make('content')
                    ->label(__('app_design.concept.content'))
                    ->helperText(__('app_design.concept.privacy'))
                    ->rows(30)
                    ->required()
                    ->maxLength(AppConcepts::MAX_CHARS)
                    ->extraAttributes(['data-design-concept-content' => true]),
            ])
            ->modalSubmitActionLabel(__('app_design.concept.save'))
            ->action(function (array $data): void {
                $user = $this->user();
                $file = $data['file'] ?? null;
                $file = is_array($file) ? reset($file) : $file;
                $session = $this->app === null ? ($this->modelSession() ?? $this->modelAssistant()->start($user, null)) : null;
                $this->assistantSessionId ??= $session?->id;

                try {
                    app(AppConcepts::class)->store($user, (string) $data['content'], $this->record(), $session,
                        $file instanceof TemporaryUploadedFile ? $file->getRealPath() : null,
                        $file instanceof TemporaryUploadedFile ? $file->getClientOriginalName() : null);
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title(__('app_design.concept.saved'))->send();
            });
    }

    public function applyModelAction(): Action
    {
        return Action::make('applyModel')
            ->label(fn (): string => $this->applyLabel())
            ->icon(Heroicon::OutlinedCheckCircle)
            ->visible(fn (): bool => ! $this->isTestData() && $this->applyWorkId === null && ($session = $this->currentSession()) !== null && $this->pendingProposal($session) && $this->openTurn($session) === null)
            ->modalHeading(fn (): string => $this->isPart() ? $this->applyLabel() : __($this->app === null ? 'app_design.apply.create_heading' : 'app_design.apply.extend_heading'))
            ->modalDescription(fn (): string => __(match (true) {
                $this->isPart() => 'app_design.apply.'.$this->step.'_help',
                $this->app === null => 'app_design.apply.create_help',
                default => 'app_design.apply.extend_help',
            }))
            ->modalSubmitActionLabel(fn (): string => $this->applyLabel())
            ->fillForm(function (): array {
                $app = (array) (AppModelProposal::draft($this->modelSession())['app'] ?? []);

                return ['name' => (string) (($app['name'] ?? [])[app()->getLocale()] ?? reset($app['name']) ?: ''), 'prefix' => (string) ($app['prefix'] ?? '')];
            })
            ->schema(fn (): array => $this->app !== null || $this->isPart() ? [] : [
                TextInput::make('name')->label(__('app_designer.app_name'))->required()->maxLength(100),
                TextInput::make('prefix')->label(__('apps.prefix'))->helperText(__('app_designer.prefix_help'))->required()->regex('/^[a-z][a-z0-9]{0,19}$/'),
            ])
            ->action(function (array $data): void {
                $session = $this->currentSession();

                if ($session === null) {
                    return;
                }

                try {
                    $this->applyWorkId = $this->isPart()
                        ? $this->partAssistant()->apply($this->user(), $session)->id
                        : $this->modelAssistant()->apply($this->user(), $session, $data['name'] ?? null, $data['prefix'] ?? null)->id;
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    /** Alle 2 s, solange das Anwenden läuft: das Ergebnis übernehmen. */
    public function pollApply(): void
    {
        $item = $this->applyWorkId === null ? null : WorkItem::query()->find($this->applyWorkId);

        if ($item === null || $item->isOpen()) {
            return;
        }

        $this->applyWorkId = null;
        $result = (array) ($item->result ?? []);

        if ($item->status !== WorkItem::DONE) {
            Notification::make()->danger()->title(__('app_design.apply.failed'))->body((string) $item->message)->persistent()->send();

            return;
        }

        Notification::make()->success()->title((string) $item->message)->send();

        if (filled($result['warning'] ?? null)) {
            Notification::make()->warning()->title((string) $result['warning'])->persistent()->send();
        }

        // Neue App: weiter auf ihrer Seite „App gestalten“ (vollständig neu laden: Menü, Umschalter, Rechte).
        if ($this->app === null && isset($result['app_id'])) {
            $this->redirect(self::getUrl(['app' => (int) $result['app_id']]), navigate: false);
        }
    }

    // --- Ansicht -------------------------------------------------------------------------------------------------

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        if ($this->isTestData()) {
            return $this->testDataViewData();
        }

        if ($this->isPart()) {
            return $this->partViewData();
        }

        $user = $this->user();
        $session = $this->modelSession();
        $model = AppModelProposal::draft($session);
        $compiled = $model === [] ? null : app(AppModelProposal::class)->compile($model, $session === null ? new AgentContext($user, $this->app, AgentMode::Design) : AgentContext::of($session, $user));
        $definition = $compiled['definition'] ?? null;
        $concept = $this->concept();
        $newTables = array_map(static fn (array $t): string => (string) ($t['name'] ?? ''), array_filter((array) ($model['tables'] ?? []), 'is_array'));

        // Bei einer neuen App die ganze Definition, beim Ergänzen nur das Neue (neue Tabellen und neue Felder).
        $preview = $definition === null ? [] : self::tableSummary($definition);

        if ($this->app !== null) {
            $added = array_map(static fn (mixed $f): int => count((array) $f), (array) ($model['fields'] ?? []));
            $preview = array_values(array_filter(array_map(static function (array $table) use ($newTables, $added): ?array {
                if (in_array($table['name'], $newTables, true)) {
                    return [...$table, 'new' => true];
                }

                $count = $added[$table['name']] ?? 0;

                return $count === 0 ? null : [...$table, 'fields' => array_slice($table['fields'], -$count), 'new' => false];
            }, $preview)));
        }

        $graph = $definition === null || $this->app !== null ? null : DefinitionGraph::build($definition);

        // Ohne Entwurf an einer App: das zuletzt angewendete Datenmodell zur Ansicht (neue App mit Diagramm).
        $last = $model === [] && $this->app !== null ? $this->modelAssistant()->lastApplied($user, $this->app) : null;

        if ($last !== null) {
            $lastNew = (bool) ($last['new_app'] ?? false);
            $preview = array_map(static fn (array $table): array => [...$table, 'new' => $lastNew || in_array($table['name'], (array) ($last['new'] ?? []), true)], self::tableSummary(['tables' => (array) ($last['tables'] ?? [])]));
            $graph = $lastNew ? DefinitionGraph::build(['tables' => (array) ($last['tables'] ?? []), 'external_tables' => (array) ($last['external_tables'] ?? [])]) : null;
        }

        return [
            'record' => $this->record(),
            'step' => $this->step,
            'lastApplied' => $last === null ? null : self::appliedAt((string) $last['at']),
            'lastItems' => [],
            'items' => [],
            'available' => $this->assistantAvailable(),
            'assistant' => $this->assistantView(),
            'steps' => $this->steps(),
            'concept' => $concept,
            'conceptHtml' => $concept === null ? null : Documentation::markdown($concept->content),
            'versions' => $concept === null ? collect() : app(AppConcepts::class)->versions($this->record(), $this->record() === null ? $session : null),
            'drafts' => $this->app === null ? $this->modelAssistant()->drafts($user) : [],
            'session' => $session,
            'model' => $model,
            'problems' => $compiled['problems'] ?? [],
            'preview' => $preview,
            'planSteps' => array_map(static fn (ChangeStep $s): array => ['label' => $s->label, 'kind' => $s->kind, 'action' => $s->action, 'level' => $s->level], $compiled['plan']->steps ?? []),
            'diagram' => $graph === null || $graph->isEmpty() ? null : [...DataModelPage::viewDataFor($graph), 'storageKey' => 'saft.app-design.fields'],
            'pending' => AppModelProposal::pending($session),
            'applyWorkId' => $this->applyWorkId,
        ];
    }

    /**
     * Daten der Seite in einem Schritt nach dem Datenmodell: Einträge des Entwurfs, Probleme, geplante Schritte.
     *
     * @return array<string, mixed>
     */
    private function partViewData(): array
    {
        $user = $this->user();
        $session = $this->currentSession();
        $items = AppPartProposal::items($session);
        $compiled = $items === [] ? null : app(AppPartProposal::class)->compile($items, $session === null
            ? new AgentContext($user, $this->app, AgentMode::Design, ['assistant' => DesignStepProfile::ASSISTANT, 'step' => $this->step])
            : AgentContext::of($session, $user));
        $concept = $this->concept();
        // Ohne Entwurf der zuletzt angewendete Vorschlag zur Ansicht (Menüs zeigen den Menübaum von heute).
        $last = $items === [] && $this->step !== MenusStep::KEY ? $this->partAssistant()->lastApplied($user, (int) $this->app, $this->step) : null;
        $shown = $items !== [] ? $items : ($last['items'] ?? []);

        return [
            'record' => $this->record(),
            'step' => $this->step,
            'lastApplied' => $last === null ? null : self::appliedAt($last['at']),
            'lastItems' => $last === null ? [] : $this->templateLinks($this->itemRows($last['items'])),
            'items' => $this->itemRows($items),
            'rolePreview' => $this->step === RolesStep::KEY && $shown !== [] ? RolesStep::preview($shown, $this->record()) : null,
            'menuTree' => $this->step === MenusStep::KEY ? $this->menuTree($compiled['definition'] ?? null) : null,
            'available' => $this->assistantAvailable(),
            'assistant' => $this->assistantView(),
            'steps' => $this->steps(),
            'concept' => $concept,
            'conceptHtml' => $concept === null ? null : Documentation::markdown($concept->content),
            'versions' => $concept === null ? collect() : app(AppConcepts::class)->versions($this->record(), null),
            'drafts' => [],
            'session' => $session,
            'model' => [],
            'problems' => $compiled['problems'] ?? [],
            'preview' => [],
            'planSteps' => self::planSteps($compiled['plan']->steps ?? []),
            'diagram' => null,
            'pending' => AppPartProposal::pending($session),
            'applyWorkId' => $this->applyWorkId,
        ];
    }

    /**
     * Zeilen des Plans; Regeln, Läufe und Prozesse mit ihrer Art, bei gleichem Namen dazu mit dem fachlichen Schlüssel
     * (P6b.3a: zwei „Wiedervorlage an mich“ für verschiedene Tabellen).
     *
     * @param  list<ChangeStep>  $steps
     * @return list<array{label: string, kind: string, action: string, level: string, notes: list<string>}>
     */
    private static function planSteps(array $steps): array
    {
        $counts = array_count_values(array_map(static fn (ChangeStep $s): string => $s->kind.':'.$s->label, $steps));

        return array_map(static function (ChangeStep $step) use ($counts): array {
            $kind = $step->kind === 'automation' ? ($step->target['kind'] ?? null) : null;
            $label = $step->label;

            if (is_string($kind) && in_array($kind, ProcessFormat::KINDS, true)) {
                $kindLabel = __('automation.kinds.'.$kind);
                $name = (string) ($step->target['name'] ?? '');
                $label = __('app_design.automation.item.member', ['name' => $label, 'kind' => $counts[$step->kind.':'.$step->label] > 1 && $name !== '' ? $kindLabel.', '.$name : $kindLabel]);
            }

            return ['label' => $label, 'kind' => $step->kind, 'action' => $step->action, 'level' => $step->level, 'notes' => $step->notes];
        }, $steps);
    }

    /**
     * Einträge eines Schritts für die Liste der Seite. Vorlagen mit Inhalt (B-245) zeigen dazu die Zusammenfassung, die
     * Notiz des Vorlagen-Assistenten und den Inhalt als Quelltext zum Aufklappen.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array{title: string, description: string, summary: string, note: string, source: string, url: string|null}>
     */
    private function itemRows(array $items): array
    {
        $templates = $this->step === TemplatesStep::KEY;

        if ($this->step === AutomationStep::KEY) {
            $step = app(AutomationStep::class);
            $app = $this->record();

            return array_map(static fn (array $item): array => [...$step->itemRow($item, $app), 'note' => '', 'source' => '', 'url' => null], $items);
        }

        return array_map(fn (array $item): array => [
            'title' => (string) ($item['title'] ?? $item['name'] ?? $item['entry'] ?? $item['label'] ?? ''),
            'description' => match ($this->step) {
                MenusStep::KEY => self::menuItemText($item),
                TemplatesStep::KEY => TemplatesStep::itemText($item),
                default => (string) ($item['description'] ?? ''),
            },
            'summary' => match (true) {
                $templates && array_key_exists('body', $item) => TemplatesStep::contentSummary($item),
                $templates => __('app_design.templates.item.inactive'),
                default => (string) ($item['summary'] ?? ''),
            },
            'note' => $templates ? (string) ($item['note'] ?? '') : '',
            'source' => $templates ? self::templateSource($item) : '',
            'url' => null,
        ], $items);
    }

    /**
     * Inhalt einer Vorlage als Quelltext: Empfänger, Inhalt, Dateiname und E-Mail-Teile, soweit gesetzt.
     *
     * @param  array<string, mixed>  $item
     */
    private static function templateSource(array $item): string
    {
        if (! array_key_exists('body', $item)) {
            return '';
        }

        $parts = [];

        foreach (['recipient', 'body', 'file_name', ...TemplatesStep::MAIL_PARTS] as $part) {
            if (filled($item[$part] ?? null)) {
                $parts[] = '— '.__('documents.templates.fields.'.$part).' —'."\n".trim((string) $item[$part]);
            }
        }

        return implode("\n\n", $parts);
    }

    /**
     * Angelegte Vorlagen: Link zum Vorlagen-Editor, solange es sie gibt (der Inhalt entsteht dort).
     *
     * @param  list<array{title: string, description: string, summary: string, note: string, source: string, url: string|null}>  $rows
     * @return list<array{title: string, description: string, summary: string, note: string, source: string, url: string|null}>
     */
    private function templateLinks(array $rows): array
    {
        if ($this->step !== TemplatesStep::KEY) {
            return $rows;
        }

        $ids = DocumentTemplate::query()->where('app_id', $this->app)->whereIn('name', array_column($rows, 'title'))->pluck('id', 'name');

        return array_map(static fn (array $row): array => [...$row, 'url' => isset($ids[$row['title']]) ? DocumentTemplateResource::getUrl('edit', ['record' => $ids[$row['title']]]) : null], $rows);
    }

    /** Zeitpunkt des Anwendens für die Zeile „Zuletzt angewendet am …“. */
    private static function appliedAt(string $at): string
    {
        return __('app_design.preview.last_applied', ['date' => Carbon::parse($at)->timezone(config('app.timezone'))->format('d.m.Y H:i')]);
    }

    /**
     * Menübaum der App vorher und – mit gültigem Entwurf – nachher, mit Markierungen (Schritt Menüs).
     *
     * @param  array<string, mixed>|null  $definition  Definition mit dem eingefügten Entwurf
     * @return array{before: list<array<string, mixed>>, after: list<array<string, mixed>>|null}
     */
    private function menuTree(?array $definition): array
    {
        $current = (array) (app(AppDefinition::class)->build($this->record(), AppDefinition::PARTS, $this->user())['menus'] ?? []);

        return [
            'before' => MenusStep::rows($current),
            'after' => $definition === null ? null : MenusStep::rows((array) ($definition['menus'] ?? []), $current),
        ];
    }

    /** @param  array<string, mixed>  $item  Eintrag des Entwurfs im Schritt Menüs, als Satz */
    private static function menuItemText(array $item): string
    {
        $parts = blank($item['entry'] ?? null)
            ? [__('app_design.menus.item.new', ['parent' => (string) ($item['parent'] ?? '')])]
            : array_filter([
                filled($item['label'] ?? null) ? __('app_design.menus.item.label', ['label' => (string) $item['label']]) : null,
                filled($item['parent'] ?? null) ? __('app_design.menus.item.parent', ['parent' => (string) $item['parent']]) : null,
            ]);

        if (filled($item['position'] ?? null)) {
            $parts[] = __('app_design.menus.item.position', ['position' => (int) $item['position']]);
        }

        if (filled($item['icon'] ?? null)) {
            $parts[] = __('app_design.menus.item.icon', ['icon' => (string) $item['icon']]);
        }

        return implode(' · ', $parts);
    }

    /**
     * Schrittübersicht (APPS.md §7.1.3, Nr. 71, Punkt 1): Datenmodell zuerst, danach frei wählbar an einer erzeugten
     * App; seit P6b.3a (Schritt „Automatisierung“) folgt keiner mehr.
     *
     * @return list<array{key: string, label: string, state: string, current: bool}>
     */
    private function steps(): array
    {
        $user = $this->user();
        $model = $this->isPart() ? $this->modelAssistant()->latest($user, $this->app) : $this->modelSession();
        $steps = [['key' => AppModelProfile::STEP, 'label' => __('app_design.steps.datamodel'), 'current' => $this->step === AppModelProfile::STEP, 'state' => match (true) {
            AppModelProposal::pending($model) => 'proposed',
            AppModelProposal::draft($model) !== [] => 'draft',
            $this->app !== null => 'done',
            default => 'open',
        }]];

        foreach (array_keys(DesignSteps::STEPS) as $key) {
            $session = $this->app === null ? null : $this->partAssistant()->latest($user, $this->app, $key);
            $steps[] = ['key' => $key, 'label' => __('app_design.steps.'.$key), 'current' => $this->step === $key, 'state' => match (true) {
                $this->app === null => 'after_create',
                AppPartProposal::pending($session) => 'proposed',
                AppPartProposal::items($session) !== [] => 'draft',
                AppPartProposal::meta($session, 'done') !== null => 'done',
                default => 'open',
            }];
        }

        $counts = $this->app === null ? [] : $this->testDataService()->counts($this->record());
        $steps[] = ['key' => TestDataService::STEP, 'label' => __('app_design.steps.testdata'), 'current' => $this->isTestData(), 'state' => match (true) {
            $this->app === null => 'after_create',
            $counts !== [] => 'done',
            default => 'open',
        }];

        return $steps;
    }

    /**
     * Tabellen der Vorschau: je Feld Name, Typ und – wo sinnvoll – Verknüpfung, Formel oder Auswahlwerte.
     *
     * @param  array<string, mixed>  $definition
     * @return list<array{name: string, label: string, fields: list<array{name: string, label: string, type: string, detail: string}>}>
     */
    private static function tableSummary(array $definition): array
    {
        $locale = app()->getLocale();
        $default = AppLocale::default();
        $pick = static fn (mixed $label, string $fallback): string => is_array($label) ? (string) ($label[$locale] ?? $label[$default] ?? $fallback) : (filled($label) ? (string) $label : $fallback);

        return array_map(static fn (array $table): array => [
            'name' => (string) $table['name'],
            'label' => $pick($table['label'] ?? null, (string) $table['name']),
            'fields' => array_map(static function (array $field) use ($pick): array {
                $type = FieldType::tryFrom((string) ($field['type'] ?? ''));
                $options = (array) ($field['options'] ?? []);

                return [
                    'name' => (string) $field['name'],
                    'label' => $pick($field['label'] ?? null, (string) $field['name']),
                    'type' => ($type?->label() ?? (string) ($field['type'] ?? ''))
                        .($type === FieldType::Computed && in_array($options['result'] ?? null, ['date', 'datetime'], true) ? ', '.$type->valueType($options)->label() : ''),
                    'detail' => match ($type) {
                        FieldType::Relation => '→ '.(string) ($options['table'] ?? ''),
                        FieldType::Computed => '= '.(string) ($options['formula'] ?? ''),
                        FieldType::Number => (string) ($options['pattern'] ?? ''),
                        FieldType::Select => implode(', ', array_map(static fn (mixed $o): string => (string) (is_array($o) ? ($o['value'] ?? '') : $o), (array) ($options['options'] ?? []))),
                        default => '',
                    },
                ];
            }, (array) ($table['fields'] ?? [])),
        ], (array) ($definition['tables'] ?? []));
    }

    private function concept(): ?AppConcept
    {
        return app(AppConcepts::class)->current($this->record(), $this->record() === null ? $this->modelSession() : null);
    }

    private function record(): ?App
    {
        return $this->app === null ? null : App::query()->find($this->app);
    }

    private function modelSession(): ?AssistantSession
    {
        $user = auth()->user();

        return $user instanceof User ? $this->modelAssistant()->find($user, $this->assistantSessionId) : null;
    }

    private function lastKind(): ?string
    {
        return $this->currentSession()?->messages()->reorder()->where('role', 'assistant')->latest('id')->value('kind');
    }

    private function modelAssistant(): AppModelAssistant
    {
        return app(AppModelAssistant::class);
    }

    // --- Schritt „Testdaten“ (B-241, Nr. 75) ----------------------------------------------------------------------

    /** Schritt „Testdaten“ an einer erzeugten App? */
    private function isTestData(): bool
    {
        return $this->app !== null && $this->step === TestDataService::STEP;
    }

    /** Auswahl je Tabelle vorbelegen (nicht gewählt, Vorgabe-Anzahl) und eine offene Arbeit übernehmen. */
    private function loadTestData(): void
    {
        $app = $this->record();

        if ($app === null) {
            return;
        }

        $this->testData = [];

        foreach ($this->testDataService()->planner()->tables($app, $this->user()) as $entry) {
            $this->testData[$entry['table']->name] = ['on' => false, 'count' => min(TestDataPlanner::DEFAULT_COUNT, max(1, TestDataPlanner::MAX_TABLE - $entry['test']))];
        }

        $this->testDataWorkId = $this->testDataService()->openWork($app)?->id;
    }

    /** Knopf „Testdaten erzeugen“. */
    public function createTestData(): void
    {
        $app = $this->record();

        if ($app === null || $this->testDataWorkId !== null) {
            return;
        }

        $selection = [];

        foreach ($this->testData as $table => $choice) {
            if ((bool) ($choice['on'] ?? false)) {
                $selection[(string) $table] = (int) ($choice['count'] ?? 0);
            }
        }

        try {
            $this->testDataWorkId = $this->testDataService()->start($this->user(), $app, $selection, $this->testDataHint)->id;
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    /** Knopf „Testdaten entfernen“, mit Rückfrage. */
    public function removeTestDataAction(): Action
    {
        return Action::make('removeTestData')
            ->label(__('app_design.testdata.remove'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->outlined()
            ->requiresConfirmation()
            ->modalHeading(__('app_design.testdata.remove_heading'))
            ->modalDescription(__('app_design.testdata.remove_confirm'))
            ->visible(fn (): bool => $this->testDataWorkId === null && $this->testDataService()->canRemove(auth()->user(), $this->record()))
            ->extraAttributes(['data-testdata-remove' => true])
            ->action(function (): void {
                try {
                    $this->testDataWorkId = $this->testDataService()->remove($this->user(), $this->record() ?? throw new BusinessRuleException(__('assistant.errors.not_available')))->id;
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    /** Alle 2 s, solange Testdaten erzeugt oder entfernt werden: das Ergebnis übernehmen. */
    public function pollTestData(): void
    {
        $item = $this->testDataWorkId === null ? null : WorkItem::query()->find($this->testDataWorkId);

        if ($item === null || $item->isOpen()) {
            return;
        }

        $this->testDataWorkId = null;

        if ($item->status !== WorkItem::DONE) {
            Notification::make()->danger()->title(__('app_design.testdata.failed'))->body((string) $item->message)->persistent()->send();
        } else {
            Notification::make()->success()->title((string) $item->message)->send();
        }

        $this->loadTestData();
    }

    /** @return array<string, mixed> */
    private function testDataViewData(): array
    {
        $app = $this->record();
        $user = $this->user();
        $service = $this->testDataService();
        $latest = $service->latest($app);
        $concept = $this->concept();
        $tables = array_map(fn (array $entry): array => [
            'name' => $entry['table']->name,
            'label' => (string) $entry['table']->label,
            'test' => $entry['test'],
            'reason' => $entry['reason'] === null ? null : __('app_design.testdata.reasons.'.$entry['reason']),
            'fields' => count($entry['fields']),
            'links' => array_values(array_unique(array_map(static fn (array $r): string => (string) ($r['field']->label), $entry['relations']))),
            'max' => max(0, TestDataPlanner::MAX_TABLE - $entry['test']),
        ], $service->planner()->tables($app, $user));

        return [
            'record' => $app,
            'step' => $this->step,
            'steps' => $this->steps(),
            'concept' => $concept,
            'conceptHtml' => $concept === null ? null : Documentation::markdown($concept->content),
            'versions' => $concept === null ? collect() : app(AppConcepts::class)->versions($app, null),
            'drafts' => [],
            'session' => null,
            'available' => $service->canCreate($user, $app),
            'assistant' => $this->assistantView(),
            'applyWorkId' => null,
            'testDataTables' => $tables,
            'testDataTotal' => array_sum(array_column($tables, 'test')),
            'testDataLatest' => $latest === null ? null : [
                'at' => (string) $latest->created_at?->timezone(config('app.timezone'))->format('d.m.Y H:i'),
                'person' => $latest->user->name ?? '–',
                'hint' => (string) $latest->hint,
                'skipped' => array_map('strval', (array) ($latest->summary['skipped'] ?? [])),
                'skipped_count' => (int) ($latest->summary['skipped_count'] ?? 0),
            ],
            'testDataWorkId' => $this->testDataWorkId,
            'testDataLimits' => ['table' => TestDataPlanner::MAX_TABLE, 'run' => TestDataPlanner::MAX_RUN],
        ];
    }

    private function testDataService(): TestDataService
    {
        return app(TestDataService::class);
    }

    /** Ein Schritt nach dem Datenmodell (an einer erzeugten App)? */
    private function isPart(): bool
    {
        return $this->app !== null && $this->step !== AppModelProfile::STEP && DesignSteps::has($this->step);
    }

    /** Sitzung des gezeigten Schritts. */
    private function currentSession(): ?AssistantSession
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return null;
        }

        return $this->isPart() ? $this->partAssistant()->find($user, $this->assistantSessionId) : $this->modelSession();
    }

    private function openTurn(AssistantSession $session): ?WorkItem
    {
        return $this->isPart() ? $this->partAssistant()->openWork($session) : $this->modelAssistant()->openWork($session);
    }

    private function pendingProposal(?AssistantSession $session): bool
    {
        return $this->isPart() ? AppPartProposal::pending($session) : AppModelProposal::pending($session);
    }

    private function applyLabel(): string
    {
        return __(match (true) {
            $this->isPart() => 'app_design.apply.'.$this->step,
            $this->app === null => 'app_design.apply.create',
            default => 'app_design.apply.extend',
        });
    }

    private function partAssistant(): AppPartAssistant
    {
        return app(AppPartAssistant::class);
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
