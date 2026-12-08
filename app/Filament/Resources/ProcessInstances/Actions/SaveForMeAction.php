<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessInstances\Actions;

use App\Auth\RoleSimulation;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessRequests;
use App\Support\Translations;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * „Für mich speichern“ (B-051 P6a.1b, ARCHITECTURE Nr. 51, 65): aus einem Lauf des Assistenten wird ein persönlicher Lauf
 * der Person, der die Instanz gehört, mit Name, Grenze, Vorschau und auf Wunsch gleich dem Antrag „für alle“ (Nr. 66).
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
            ])
            ->schema([
                TextInput::make('name')->label(__('processes.ui.save.name'))->required()->maxLength(120),
                Textarea::make('description')->label(__('processes.ui.save.description'))->rows(2)->maxLength(500),
                TextInput::make('max_records')->label(__('processes.ui.save.max_records'))->helperText(__('processes.ui.save.max_records_help'))
                    ->integer()->minValue(1)->required(),
                Toggle::make('preview')->label(__('processes.ui.save.preview'))->helperText(__('processes.ui.save.preview_help')),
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
                        $description === '' ? null : [$locale => $description], (int) $data['max_records'], (bool) ($data['preview'] ?? true));

                    if (($data['request'] ?? false) && $definition->current_version !== null) {
                        app(ProcessRequests::class)->request($definition, $user, (string) ($data['note'] ?? ''));
                    }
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

    /** Darf die Person diesen Lauf des Assistenten für sich speichern? */
    public static function allowed(ProcessInstance $instance, mixed $user): bool
    {
        return $user instanceof User && $instance->isAdHoc() && $instance->user_id === $user->id && $instance->status !== ProcessInstance::REPLACED
            && $user->is_active && ! app(RoleSimulation::class)->isActive() && ProcessPermissions::canOwn($user, $instance->app_id);
    }
}
