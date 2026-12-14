<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessInstances\Actions;

use App\Auth\RoleSimulation;
use App\Commands\FieldRuleException;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\ParamSuggestions;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessRequests;
use App\Support\Translations;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * „Für mich speichern“ (B-051 P6a.1b, ARCHITECTURE Nr. 51, 65): aus einem Lauf des Assistenten wird ein persönlicher Lauf
 * der Person, der die Instanz gehört, mit Name, Grenze, Vorschau und auf Wunsch gleich dem Antrag „für alle“ (Nr. 66).
 * Feste Werte, die SAFT als Parameter vorschlägt (B-228, ParamSuggestions), wählt die Person mit Bezeichnung und Vorgabe.
 */
final class SaveForMeAction
{
    public const string NAME = 'save_for_me';

    public static function make(ProcessInstance $instance): Action
    {
        return Action::make(self::NAME)
            ->label(__('processes.ui.save.action'))
            ->icon('heroicon-o-bookmark')
            ->color('gray')
            ->visible(static fn (): bool => self::allowed($instance, auth()->user()))
            ->modalHeading(__('processes.ui.save.heading'))
            ->modalDescription(__('processes.ui.save.help').($instance->parent_id !== null ? ' '.__('processes.ui.save.follow') : ''))
            ->modalSubmitActionLabel(__('processes.ui.save.submit'))
            ->fillForm(static fn (): array => [
                'name' => $instance->displayName(),
                'description' => Translations::pick((array) ($instance->document()['description'] ?? [])),
                'max_records' => (int) (((array) $instance->limits)['max_records'] ?? max(1, count($instance->hitVersions()))),
                'preview' => true,
                'request' => false,
                'params' => self::suggestions($instance),
            ])
            ->schema([
                TextInput::make('name')->label(__('processes.ui.save.name'))->required()->maxLength(120),
                Textarea::make('description')->label(__('processes.ui.save.description'))->rows(2)->maxLength(500),
                TextInput::make('max_records')->label(__('processes.ui.save.max_records'))->helperText(__('processes.ui.save.max_records_help'))
                    ->integer()->minValue(1)->required(),
                Toggle::make('preview')->label(__('processes.ui.save.preview'))->helperText(__('processes.ui.save.preview_help')),
                ...self::paramFields($instance),
                Toggle::make('request')->label(__('processes.ui.save.request'))->helperText(__('processes.ui.save.request_help'))->live(),
                Textarea::make('note')->label(__('processes.ui.request.note'))->rows(2)->maxLength(ProcessRequests::MAX_TEXT)
                    ->visible(static fn (Get $get): bool => (bool) $get('request')),
            ])
            ->action(static function (array $data, Action $action) use ($instance): void {
                $user = auth()->user();
                abort_unless($user instanceof User, 403);
                $locale = app()->getLocale();
                $description = trim((string) ($data['description'] ?? ''));

                try {
                    $definition = app(PersonalProcesses::class)->fromInstance($instance, $user, [$locale => trim((string) $data['name'])],
                        $description === '' ? null : [$locale => $description], (int) $data['max_records'], (bool) ($data['preview'] ?? true),
                        self::chosen((array) ($data['params'] ?? [])));

                    if (($data['request'] ?? false) && $definition->current_version !== null) {
                        app(ProcessRequests::class)->request($definition, $user, (string) ($data['note'] ?? ''));
                    }
                } catch (FieldRuleException $e) {
                    // Ungültige Vorgabe eines Parameters (B-228): Dialog bleibt offen, die Person korrigiert sie.
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();

                    return;
                } catch (AuthorizationException|BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()
                    ->title(__('processes.ui.save.done', ['name' => $definition->displayName()]))
                    ->body($definition->current_version === null ? __('processes.ui.save.draft') : (($data['request'] ?? false) ? __('processes.ui.request.sent') : null))
                    ->send();
                $action->redirect(ProcessDefinitionResource::getUrl('edit', ['record' => $definition]));
            });
    }

    /**
     * Vorschläge für Parameter als Zeilen des Formulars (B-228).
     *
     * @return list<array{name: string, title: string, places: string, chosen: bool, label: string, default: string}>
     */
    private static function suggestions(ProcessInstance $instance): array
    {
        return array_map(static fn (array $suggestion): array => [
            'name' => $suggestion['name'],
            'title' => Translations::pick($suggestion['label'], $suggestion['name']).' · '.__('processes.ui.param_types.'.$suggestion['type']),
            'places' => implode(' · ', array_map(static fn (array $place): string => (string) __('processes.ui.save.param_'.$place['kind'], ['text' => $place['text']]), $suggestion['places'])),
            'chosen' => $suggestion['chosen'],
            'label' => Translations::pick($suggestion['label'], $suggestion['name']),
            'default' => $suggestion['default'],
        ], app(ParamSuggestions::class)->suggest($instance->document(), PersonalProcesses::reference($instance)));
    }

    /**
     * Abschnitt „Feste Werte als Parameter“: je Vorschlag wählen, Bezeichnung und Vorgabe; dazu der Hinweis auf Parameter
     * „Datensatz“, die nicht nach Zeitplan starten.
     *
     * @return list<Section|Text>
     */
    private static function paramFields(ProcessInstance $instance): array
    {
        $fields = [];

        if (self::suggestions($instance) !== []) {
            $fields[] = Section::make(__('processes.ui.save.params'))->description(__('processes.ui.save.params_help'))->compact()->schema([
                Repeater::make('params')->hiddenLabel()->addable(false)->deletable(false)->reorderable(false)
                    ->itemLabel(static fn (array $state): string => (string) ($state['title'] ?? ''))
                    ->columns(2)
                    ->schema([
                        Hidden::make('name'),
                        Hidden::make('title'),
                        Hidden::make('places'),
                        Toggle::make('chosen')->label(__('processes.ui.save.param_chosen'))->helperText(static fn (Get $get): string => (string) $get('places'))
                            ->live()->columnSpanFull(),
                        TextInput::make('label')->label(__('processes.ui.save.param_label'))->maxLength(120)
                            ->visible(static fn (Get $get): bool => (bool) $get('chosen')),
                        TextInput::make('default')->label(__('processes.ui.save.param_default'))->helperText(__('processes.ui.save.param_default_help'))->maxLength(255)
                            ->visible(static fn (Get $get): bool => (bool) $get('chosen')),
                    ]),
            ]);
        }

        $records = array_map(static fn (array $param): string => Translations::pick((array) ($param['label'] ?? []), (string) ($param['name'] ?? '?')),
            array_filter((array) ($instance->document()['params'] ?? []), static fn (mixed $param): bool => is_array($param) && ($param['type'] ?? null) === ProcessFormat::RECORD_PARAM));

        if ($records !== []) {
            $fields[] = Text::make(__('processes.ui.save.record_params', ['names' => implode(', ', $records)]))->color('gray');
        }

        return $fields;
    }

    /**
     * Gewählte Vorschläge je Name, für PersonalProcesses::fromInstance().
     *
     * @param  array<mixed>  $rows
     * @return array<string, array{label: string, default: string}>
     */
    private static function chosen(array $rows): array
    {
        $chosen = [];

        foreach ($rows as $row) {
            if (is_array($row) && ($row['chosen'] ?? false) && is_string($row['name'] ?? null)) {
                $chosen[$row['name']] = ['label' => (string) ($row['label'] ?? ''), 'default' => (string) ($row['default'] ?? '')];
            }
        }

        return $chosen;
    }

    /** Darf die Person diesen Lauf des Assistenten für sich speichern? */
    public static function allowed(ProcessInstance $instance, mixed $user): bool
    {
        // Prozesse (B-051 P6a.2a, Entscheid F5): kein „Für mich speichern“, persönliche Prozesse kommen später.
        return $user instanceof User && $instance->isAdHoc() && ! $instance->isProcess() && $instance->user_id === $user->id && $instance->status !== ProcessInstance::REPLACED
            && $user->is_active && ! app(RoleSimulation::class)->isActive() && ProcessPermissions::canOwn($user, $instance->app_id);
    }
}
