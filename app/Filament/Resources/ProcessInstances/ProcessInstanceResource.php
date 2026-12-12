<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessInstances;

use App\Ai\RecordChoices;
use App\Apps\AppPermissions;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\Processes\ProcessResource;
use App\Filament\Resources\ProcessInstances\Pages\ListAssistantRuns;
use App\Filament\Resources\ProcessInstances\Pages\ViewProcessInstance;
use App\Filament\Support\LocalizedTitleCase;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessWait;
use App\Models\User;
use App\Processes\ProcessPermissions;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Seite einer Instanz (PROCESSES.md §7.7, §12): Zustand und Fortschritt, Vorschau, Protokoll, Abbrechen und Fortsetzen.
 * Ohne allgemeine Liste; die Instanzen stehen je Lauf auf dessen Seite, die Läufe des Assistenten (ohne Definition)
 * auf der Seite „Läufe des Assistenten“ (ListAssistantRuns). Sehen darf die startende Person und wer die Läufe der App
 * verwaltet (ProcessInstancePolicy); eine fremde Instanz endet in 404.
 */
class ProcessInstanceResource extends Resource
{
    use LocalizedTitleCase;

    protected static ?string $model = ProcessInstance::class;

    protected static ?string $slug = 'process-instances';

    protected static ?string $recordRouteKeyName = 'uuid';

    protected static bool $shouldRegisterNavigation = false;

    public static function getModelLabel(): string
    {
        return __('processes.ui.instance');
    }

    public static function getPluralModelLabel(): string
    {
        return __('processes.ui.instances');
    }

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof ProcessInstance ? $record->displayName() : '';
    }

    /** Eigene Instanzen und die der Apps, deren Läufe die Person verwaltet (Nr. 60). */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery()->with(['process_definition', 'process_version', 'user']);

        if (! $user instanceof User) {
            return $query->whereKey([]);
        }

        if (AppPermissions::can($user, ProcessPermissions::MANAGE, null)) {
            return $query;
        }

        $apps = AppPermissions::appIds($user, ProcessPermissions::MANAGE);

        return $query->where(static fn (Builder $query): Builder => $query->where('user_id', $user->id)->orWhereIn('app_id', $apps));
    }

    /** Ohne eigene Liste: Brotkrumen und „Zurück“ führen zu den Läufen. */
    public static function getIndexUrl(array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?Model $tenant = null, bool $shouldGuessMissingParameters = false): string
    {
        return ProcessDefinitionResource::getUrl('index', isAbsolute: $isAbsolute, panel: $panel);
    }

    /**
     * Resource der Definition einer Instanz: „Prozesse“ für die Art process (B-142 P3.1), sonst „Läufe“.
     *
     * @return class-string<ProcessDefinitionResource|ProcessResource>
     */
    /**
     * Datensatz, für den ein Prozess läuft (B-142 P3.2): „Rechnungen: R-2026-014“ mit der heutigen Bezeichnung, wenn
     * die Person ihn sieht, sonst mit dem Schlüssel.
     */
    public static function recordLabel(ProcessInstance $instance): ?string
    {
        if ($instance->record_key === null) {
            return null;
        }

        $table = $instance->recordTable;
        $label = $table === null ? null : app(RecordChoices::class)->labelOf((string) $table->name, $instance->record_key);

        return ($table === null ? '' : $table->label.': ').($label ?? '#'.$instance->record_key);
    }

    /** Datensatz, auf den die Instanz an einem Wartepunkt wartet (`wait when`): wie recordLabel(). */
    public static function waitLabel(ProcessInstance $instance): ?string
    {
        $wait = ProcessWait::query()->with('custom_table')->where('process_instance_id', $instance->id)->first();
        $table = $wait?->custom_table;

        if ($wait === null || $table === null) {
            return null;
        }

        return $table->label.': '.(app(RecordChoices::class)->labelOf((string) $table->name, $wait->record_key) ?? '#'.$wait->record_key);
    }

    public static function definitionResource(?ProcessDefinition $definition): string
    {
        return $definition !== null && $definition->isProcess() ? ProcessResource::class : ProcessDefinitionResource::class;
    }

    public static function getPages(): array
    {
        return [
            'assistant' => ListAssistantRuns::route('/assistant'),
            'view' => ViewProcessInstance::route('/{record}'),
        ];
    }
}
