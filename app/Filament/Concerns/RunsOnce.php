<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Commands\FieldRuleException;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Support\ParamInputs;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\OneOffDocument;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessService;
use App\Processes\ProcessSummary;
use App\Processes\ProcessValidator;
use App\Support\Translations;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Lang;

/**
 * „Einmal ausführen“ im Kopf der Editoren von Läufen und Prozessen (B-275, ARCHITECTURE Nr. 117): nimmt den Stand im
 * Editor, auch ungespeichert, und speichert dort nichts. Der Dialog zeigt, was geschieht, was für die einmalige
 * Ausführung entfällt und fragt die Parameter ab. Geht es so nicht, fehlt der Knopf: Die Zusammenfassung markiert die
 * betroffene Zeile, der Grund steht darunter.
 * Nach dem Probelauf (ProcessService::proposeOnce()) bleibt der Editor offen: Die Mitteilung öffnet die Instanz zum
 * Prüfen und Freigeben in einem neuen Tab, damit ungespeicherte Arbeit nicht verloren geht.
 *
 * @property array<string, mixed>|null $data
 */
trait RunsOnce
{
    protected function runOnceAction(): Action
    {
        return Action::make('run_once')
            ->label(__('processes.ui.once.action'))
            ->icon('heroicon-o-bolt')
            ->color('gray')
            ->visible(fn (): bool => $this->mayRunOnce())
            ->modalHeading(__('processes.ui.once.heading'))
            ->modalDescription(__('processes.ui.once.description'))
            ->modalSubmitActionLabel(__('processes.ui.once.submit'))
            ->modalSubmitAction(fn (Action $action): Action|false => $this->runOnceSource()['problems'] === [] ? $action : false)
            ->schema(fn (): array => $this->runOnceSchema())
            ->fillForm(fn (): array => app(ProcessService::class)->defaults(self::runOnceSpecs($this->runOnceSource())))
            ->action(function (array $data, Action $action): void {
                $user = auth()->user();
                abort_unless($user instanceof User, 403);
                $source = $this->runOnceSource();

                if ($source['app'] === null || $source['problems'] !== []) {
                    $action->halt();

                    return;
                }

                try {
                    $instance = app(ProcessService::class)->proposeOnce($user, $source['app'], $source['document'], $data);
                } catch (FieldRuleException $e) {
                    // Ungültiger Parameter: Der Dialog bleibt offen, die Person korrigiert ihn.
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();

                    return;
                } catch (BusinessRuleException|AuthorizationException $e) {
                    Notification::make()->danger()->title($e->getMessage())->persistent()->send();

                    return;
                }

                Notification::make()->success()->persistent()
                    ->title(__('processes.ui.once.ready', ['name' => $instance->displayName()]))
                    ->body(__('processes.ui.once.ready_body'))
                    ->actions([
                        Action::make('open_once')->label(__('processes.ui.once.open'))->button()
                            ->url(ProcessInstanceResource::getUrl('view', ['record' => $instance]), shouldOpenInNewTab: true),
                    ])
                    ->send();
            });
    }

    /** Knopf nur mit dem Recht in der App des Editors; beim Anlegen erscheint er, sobald eine App gewählt ist. */
    private function mayRunOnce(): bool
    {
        $user = auth()->user();
        $appId = $this->runOnceAppId();

        return $user instanceof User && $appId !== null && ProcessPermissions::canRunOnce($user, $appId);
    }

    private function runOnceAppId(): ?int
    {
        $record = $this->getRecord();

        if ($record instanceof ProcessDefinition) {
            return (int) $record->app_id;
        }

        return is_numeric($this->data['app_id'] ?? null) ? (int) $this->data['app_id'] : null;
    }

    /**
     * Bereinigter Stand des Editors und was ihn hindert, einmal zu laufen.
     *
     * @return array{app: int|null, document: array<string, mixed>, dropped: list<string>, problems: list<array{path: string, code: string, message: string}>}
     */
    private function runOnceSource(): array
    {
        $appId = $this->runOnceAppId();
        $decoded = ProcessDefinitionForm::decode($this->data['document'] ?? null);

        if ($appId === null || $decoded['document'] === null) {
            return ['app' => $appId, 'document' => [], 'dropped' => [], 'problems' => [['path' => '', 'code' => '', 'message' => (string) ($appId === null ? __('processes.ui.check.no_app') : $decoded['error'])]]];
        }

        $once = OneOffDocument::from($decoded['document'], Translations::clean($this->data['name'] ?? null, 120), Translations::clean($this->data['description'] ?? null, 2000));
        $errors = app(ProcessValidator::class)->validate($once->document, $appId, proposal: true, once: true, actor: auth()->user() instanceof User ? auth()->user() : null)->errors;

        return [
            'app' => $appId,
            'document' => $once->document,
            'dropped' => $once->dropped,
            'problems' => $errors,
        ];
    }

    /**
     * @param  array{document: array<string, mixed>, problems: list<array{path: string, code: string, message: string}>}  $source
     * @return list<array<string, mixed>>
     */
    private static function runOnceSpecs(array $source): array
    {
        return $source['problems'] !== [] ? [] : array_values(array_filter((array) ($source['document']['params'] ?? []), 'is_array'));
    }

    /** @return list<Component> */
    private function runOnceSchema(): array
    {
        $source = $this->runOnceSource();
        $blocked = $source['problems'] !== [];
        $lines = $source['document'] === [] ? [] : app(ProcessSummary::class)->lines(
            $source['document'],
            Translations::pick((array) ($source['document']['description'] ?? [])) ?: null,
            manualStart: false,
            paths: true,
        );
        [$lines, $rest] = self::placeProblems($lines, $source['problems']);
        $notes = View::make('filament.processes.run-once')->viewData(['blocked' => $blocked, 'problems' => $rest, 'dropped' => $source['dropped']]);
        $process = ($source['document']['kind'] ?? null) === ProcessFormat::PROCESS;
        $summary = $lines === [] ? [] : [
            Section::make(__($process ? 'processes.flow.start_what' : 'processes.ui.start.what'))->compact()->schema([
                View::make('filament.processes.summary')->viewData(['lines' => $lines]),
            ]),
        ];

        if ($blocked) {
            return [$notes, ...$summary];
        }

        return [
            ...$summary,
            ...($source['dropped'] === [] ? [] : [$notes]),
            ...ParamInputs::fields(self::runOnceSpecs($source), $source['app']),
        ];
    }

    /**
     * Gründe zur Zeile der Zusammenfassung, deren Stelle sie am genauesten trifft; der Rest behält seinen Pfad.
     *
     * @param  list<array{depth: int, text: string, detail?: string, path?: string}>  $lines
     * @param  list<array{path: string, code: string, message: string}>  $problems
     * @return array{0: list<array{depth: int, text: string, detail?: string, path?: string, problems?: list<string>}>, 1: list<string>}
     */
    private static function placeProblems(array $lines, array $problems): array
    {
        $placed = [];
        $rest = [];

        foreach ($problems as $problem) {
            $found = null;
            $length = 0;

            foreach ($lines as $i => $line) {
                $path = $line['path'] ?? '';

                if (strlen($path) > $length && ($problem['path'] === $path || str_starts_with($problem['path'], $path.'.') || str_starts_with($problem['path'], $path.'['))) {
                    [$found, $length] = [$i, strlen($path)];
                }
            }

            $reason = self::onceReason($problem['code']);

            if ($found !== null) {
                $placed[$found][] = $reason === null ? $problem['message'] : (string) __('processes.ui.once.not_once', ['reason' => $reason]);
            } else {
                $rest[] = $reason ?? ($problem['path'] === '' ? '' : $problem['path'].': ').$problem['message'];
            }
        }

        foreach ($placed as $i => $reasons) {
            $lines[$i]['problems'] = array_values(array_unique($reasons));
        }

        return [$lines, array_values(array_unique($rest))];
    }

    /** Grund in Worten für die Person im Editor; die Texte des Prüfers richten sich an den Assistenten und nennen JSON. */
    private static function onceReason(string $code): ?string
    {
        $key = 'processes.ui.once.reasons.'.str_replace('processes.', '', $code);

        return Lang::has($key) ? (string) __($key, ['starter' => __('processes.ui.run_form.to_starter')]) : null;
    }
}
