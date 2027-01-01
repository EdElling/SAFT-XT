<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Schemas;

use App\Commands\CommandRegistry;
use App\Filament\Resources\ProcessDefinitions\Concerns\SyncsRunDocument;
use App\Filament\Resources\ProcessDefinitions\Pages\CreateProcessDefinition;
use App\Filament\Support\AppSelect;
use App\Filament\Support\ProcessGroupSelect;
use App\Filament\Support\StartRolesField;
use App\Filament\Support\TranslatableInputs;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\DeclaredEffect;
use App\Processes\Diagram\FlowDiagram;
use App\Processes\EffectTargets;
use App\Processes\Forms\RunDocumentForm;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessSummary;
use App\Processes\ProcessValidator;
use App\Support\Translations;
use Closure;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Rule;

/**
 * Formular eines Laufs (PROCESSES.md §12): Angaben der Definition, das Formular „Ablauf“ (B-261, RunStepsForm) und das
 * JSON `saft-process/1` im Gleichschritt (der Blockeditor folgt mit P5), darunter live das Prüfergebnis mit Pfaden, die Zusammenfassung in Sätzen und die deklarierte Wirkung. Ein
 * ungültiger Entwurf lässt sich speichern; freigeben lässt sich nur ein gültiger.
 */
class ProcessDefinitionForm
{
    private const int DEBOUNCE_MS = 800;

    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            // Assistent als Andockfenster (B-233; Zustand in der Seite, AssistsProcessDefinition). Fest positioniert.
            View::make('filament.assistant.dock')
                ->visible(static fn (mixed $livewire): bool => is_object($livewire) && method_exists($livewire, 'assistantView'))
                ->viewData(static fn (mixed $livewire): array => ['assistant' => $livewire->assistantView()]),
            ApprovalProblemSection::make(),
            Section::make(__('processes.ui.sections.definition'))->columns(2)->schema([
                AppSelect::make(permission: ProcessPermissions::MANAGE)
                    // Persönlicher Lauf: die Apps mit *Eigene Automatisierungen* (Nr. 51).
                    ->options(static fn (mixed $livewire, ?ProcessDefinition $record): array => AppSelect::options(self::permission($livewire, $record)))
                    ->default(static fn (mixed $livewire): ?int => AppSelect::defaultId(self::permission($livewire, null)))
                    ->disabledOn('edit')->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TextInput::make('key')
                    // Persönlicher Lauf: Schlüssel aus dem Namen (PersonalProcesses::freeKey()).
                    ->hidden(static fn (mixed $livewire, ?ProcessDefinition $record): bool => self::isPersonal($livewire, $record))
                    ->label(__('processes.ui.fields.key'))
                    ->helperText(__('processes.ui.fields.key_help'))
                    ->required()
                    ->maxLength(64)
                    ->regex(ProcessFormat::NAME_PATTERN)
                    ->rule(static fn (?ProcessDefinition $record) => Rule::unique('process_definitions', 'key')->ignore($record?->id))
                    ->disabledOn('edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TranslatableInputs::tabs([
                    ['name' => 'name', 'label' => __('processes.ui.fields.name'), 'required' => true, 'maxLength' => 120],
                    ['name' => 'description', 'label' => __('processes.ui.fields.description'), 'multiline' => true, 'maxLength' => 2000],
                ])->columnSpanFull(),
                Toggle::make('is_active')
                    ->label(__('processes.ui.fields.is_active'))
                    ->helperText(static fn (mixed $livewire, ?ProcessDefinition $record): string => __(self::isPersonal($livewire, $record) ? 'processes.ui.fields.is_active_help_personal' : 'processes.ui.fields.is_active_help'))
                    // Aktiv geht nur mit freigegebener Version; die Freigabe schaltet selbst ein.
                    ->disabled(static fn (?ProcessDefinition $record): bool => $record?->current_version === null)
                    ->default(false),
                // Gruppe (B-273 W3, Nr. 107): ordnet die Kachel auf der Seite „Automatisierung“; persönlich ohne Gruppe.
                ProcessGroupSelect::make(static fn (mixed $livewire, ?ProcessDefinition $record): bool => self::isPersonal($livewire, $record)),
                // Starten dürfen (B-273 W4, Nr. 108): dasselbe Recht wie im Rollenformular; persönlich ohne Recht je Definition.
                ...StartRolesField::make(
                    static fn (Model $record): ?string => $record instanceof ProcessDefinition && ! $record->isPersonal() ? $record->runPermission() : null,
                    __('automation.start_roles.help_definition'),
                    static fn (mixed $livewire, ?Model $record): bool => self::isPersonal($livewire, $record instanceof ProcessDefinition ? $record : null),
                    StartRolesField::groupOf(...),
                ),
            ]),
            ProcessRequestSection::make(),
            // Formular „Ablauf“ als Ansicht des JSON (B-261, Nr. 84).
            RunStepsForm::section(),
            // Beim Bearbeiten eingeklappt: Zusammenfassung, Prüfergebnis und Assistent zeigen den Lauf, das JSON nur auf Wunsch.
            Section::make(__('processes.ui.sections.json'))
                ->collapsible()
                ->collapsed(static fn (?ProcessDefinition $record): bool => $record !== null)
                ->extraAttributes(['data-process-json-section' => true])
                ->schema([
                    Text::make(static fn (?ProcessDefinition $record): string => self::versionsText($record))->color('gray'),
                    CodeEditor::make('document')
                        ->hiddenLabel()
                        ->language(Language::Json)
                        ->required()
                        ->live(debounce: self::DEBOUNCE_MS)
                        // Formular „Ablauf“ nachführen (B-261): gültiges JSON füllt es neu.
                        ->afterStateUpdated(static function (mixed $livewire): void {
                            if (is_object($livewire) && in_array(SyncsRunDocument::class, class_uses_recursive($livewire), true)) {
                                $livewire->runJsonChanged();
                            }
                        })
                        ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                            if (self::decode($value)['error'] !== null) {
                                $fail(__('processes.ui.check.json_invalid', ['message' => (string) self::decode($value)['error']]));
                            }
                        }),
                ]),
            Section::make(__('processes.ui.sections.check'))->schema([
                View::make('filament.processes.check')->viewData(static fn (Get $get, mixed $livewire, ?ProcessDefinition $record): array => self::check($get('document'), $record === null ? $get('app_id') : $record->app_id, self::isPersonal($livewire, $record), self::actor($record))),
            ]),
            Section::make(__('processes.ui.sections.summary'))->schema([
                View::make('filament.processes.summary')->viewData(static fn (Get $get): array => ['lines' => self::summary($get('document'), $get('description'))]),
            ]),
            Section::make(__('processes.diagram.title'))->description(__('processes.diagram.help'))->collapsible()->collapsed()
                ->extraAttributes(['data-flow-section' => true])
                ->schema([
                    View::make('filament.processes.diagram')->viewData(static fn (Get $get): array => ['diagram' => self::diagram($get('document'))]),
                ]),
            Section::make(__('processes.ui.sections.effect'))
                // Ein persönlicher Lauf handelt mit den Rechten seiner Eigentümerin, ohne Deklaration.
                ->hidden(static fn (mixed $livewire, ?ProcessDefinition $record): bool => self::isPersonal($livewire, $record))
                ->schema([
                    Text::make(__('processes.ui.effect_help'))->color('gray'),
                    View::make('filament.processes.effect')->viewData(static fn (Get $get, ?ProcessDefinition $record): array => ['entries' => self::effect($get('document')), 'targets' => self::effectTargets($get('app_id'), $record)]),
                ]),
        ]);
    }

    /** Leeres Gerüst beim Anlegen; persönlich ohne Wirkung, mit der Pflichtgrenze für Datensätze. */
    public static function template(bool $personal = false): string
    {
        return self::encode([
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::RUN,
            'trigger' => ['on' => 'manual'],
            'params' => [],
            ...($personal ? ['limits' => ['max_records' => 100]] : ['effect' => []]),
            'steps' => [],
        ]);
    }

    /**
     * Zustand des Formulars „Ablauf“ zu einem JSON (B-261): gesperrt, wenn es das Dokument nicht darstellen kann.
     *
     * @return array{run: array<string, mixed>, run_locked: bool}
     */
    public static function formState(string $json): array
    {
        $document = self::decode($json)['document'];
        $state = $document === null ? null : RunDocumentForm::state($document);

        return ['run' => $state ?? [], 'run_locked' => $state === null];
    }

    /** Persönlicher Lauf: bestehender mit Eigentümerin, oder Anlegen mit ?personal=1. */
    public static function isPersonal(mixed $livewire, ?ProcessDefinition $record): bool
    {
        return $record !== null ? $record->isPersonal() : ($livewire instanceof CreateProcessDefinition && $livewire->personal);
    }

    /** Person, deren Rechte die Prüfung eines persönlichen Laufs verlangt: die Eigentümerin, beim Anlegen die angemeldete. */
    private static function actor(?ProcessDefinition $record): ?User
    {
        $user = auth()->user();

        return $record !== null ? $record->owner : ($user instanceof User ? $user : null);
    }

    private static function permission(mixed $livewire, ?ProcessDefinition $record): string
    {
        return self::isPersonal($livewire, $record) ? ProcessPermissions::OWN : ProcessPermissions::MANAGE;
    }

    /** Nach dem Speichern eines persönlichen Laufs: gilt die neueste Version, oder bleibt sie ungültiger Entwurf? */
    public static function notifyPersonalSave(ProcessDefinition $definition): void
    {
        $latest = $definition->latestVersion();

        if ($latest === null || $definition->current_version === $latest->version) {
            return;
        }

        Notification::make()->warning()->persistent()
            ->title($definition->current_version === null
                ? __('processes.ui.personal.saved_draft')
                : __('processes.ui.personal.saved_invalid', ['version' => $definition->current_version]))
            ->send();
    }

    /** @param  array<string, mixed>  $document */
    public static function encode(array $document): string
    {
        return (string) json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @return array{document: array<string, mixed>|null, error: string|null} */
    public static function decode(mixed $json): array
    {
        if (! is_string($json) || trim($json) === '') {
            return ['document' => null, 'error' => __('processes.ui.check.json_empty')];
        }

        try {
            $document = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return ['document' => null, 'error' => $e->getMessage()];
        }

        return is_array($document) && ! array_is_list($document)
            ? ['document' => $document, 'error' => null]
            : ['document' => null, 'error' => __('processes.ui.check.json_object')];
    }

    /**
     * Prüfergebnis für die Ansicht: JSON-Fehler oder Fehler und Warnungen des ProcessValidator mit Pfad.
     *
     * @return array{json: string|null, errors: list<array{path: string, code: string, message: string}>, warnings: list<array{path: string, code: string, message: string}>, app: bool}
     */
    public static function check(mixed $json, mixed $appId, bool $personal = false, ?User $actor = null): array
    {
        $decoded = self::decode($json);

        if ($decoded['document'] === null || ! is_numeric($appId)) {
            return ['json' => $decoded['error'], 'errors' => [], 'warnings' => [], 'app' => is_numeric($appId)];
        }

        $validation = app(ProcessValidator::class)->validate($decoded['document'], (int) $appId, $personal, actor: $actor);

        return ['json' => null, 'errors' => $validation->errors, 'warnings' => $validation->warnings, 'app' => true];
    }

    /**
     * Zusammenfassung, vorne die Beschreibung (Text oder {Sprache: Text}).
     *
     * @return list<array{depth: int, text: string, detail?: string}>
     */
    public static function summary(mixed $json, mixed $description = null): array
    {
        $document = self::decode($json)['document'];
        $description = is_array($description) || is_string($description) ? Translations::pick($description) : null;

        return $document === null ? [] : app(ProcessSummary::class)->lines($document, $description);
    }

    /**
     * Ablaufbild zum Stand im Editor (B-287); leer, solange das JSON nicht lesbar ist.
     *
     * @return array<string, mixed>
     */
    public static function diagram(mixed $json): array
    {
        return app(FlowDiagram::class)->forDocument(self::decode($json)['document'] ?? []);
    }

    /** @return list<array{command: string, table: string|null}> */
    public static function effect(mixed $json): array
    {
        $document = self::decode($json)['document'];

        return $document === null ? [] : DeclaredEffect::fromArray((array) ($document['effect'] ?? []))->toArray();
    }

    /**
     * „Datensätze ändern: Rechnungen (record.update)“, „Prozess starten: Zahlung überwachen (process.start)“.
     *
     * @param  array{command: string, table: string|null}  $entry
     */
    public static function effectLabel(array $entry, EffectTargets $targets): string
    {
        $key = 'processes.ui.commands.'.str_replace('.', '_', $entry['command']);
        $registry = app(CommandRegistry::class);
        // Eigene Bezeichnung der Wirkung (Mehrzahl), sonst die des Befehlskatalogs, zuletzt der technische Name.
        $command = match (true) {
            Lang::has($key) => __($key),
            $registry->has($entry['command']) => $registry->get($entry['command'])->label(),
            default => $entry['command'],
        };
        $target = $targets->name($entry);

        return $command.($target === null ? '' : ': '.$target).' ('.$entry['command'].')';
    }

    /** Namen der Ziele für die App des Datensatzes, beim Anlegen für die gewählte. */
    public static function effectTargets(mixed $appId, ?ProcessDefinition $record): EffectTargets
    {
        $id = $record === null ? $appId : $record->app_id;

        return new EffectTargets(is_numeric($id) ? (int) $id : null);
    }

    /** „Freigegeben: Version 2 · Neueste: Version 3 (Entwurf)“. */
    public static function versionsText(?ProcessDefinition $record): string
    {
        $latest = $record?->latestVersion();

        if ($record === null || $latest === null) {
            return __('processes.ui.versions.new');
        }

        if ($record->isPersonal()) {
            $current = $record->current_version === null ? __('processes.ui.versions.personal_none') : __('processes.ui.versions.personal_current', ['version' => $record->current_version]);

            return $record->current_version === $latest->version ? $current : $current.' · '.__('processes.ui.versions.personal_invalid', ['version' => $latest->version]);
        }

        $approved = $record->current_version === null ? __('processes.ui.versions.none') : __('processes.ui.versions.approved', ['version' => $record->current_version]);

        return $latest->isApproved()
            ? __('processes.ui.versions.latest_approved', ['version' => $latest->version])
            : $approved.' · '.__('processes.ui.versions.draft', ['version' => $latest->version]);
    }
}
