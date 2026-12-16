<?php

declare(strict_types=1);

namespace App\Tasks\Types;

use App\Apps\AppPermissions;
use App\Exceptions\BusinessRuleException;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessService;
use App\Processes\ProcessTriggers;
use App\Tasks\TaskResult;
use App\Tasks\TaskSkipped;
use App\Tasks\TaskType;
use Filament\Forms\Components\Select;

/**
 * Aufgabe „Prozess starten“ (B-142 P1b.1, PROCESSES.md §8.5): startet einen Lauf mit den Vorgaben seiner Parameter. Ein
 * Lauf für alle startet ohne Person mit der deklarierten Wirkung, ein persönlicher als Arbeit seiner Eigentümerin.
 * Seit B-142 P3.4a auch einen Prozess, der von Hand startet (nicht an einem Datensatz); übersprungen wird er, solange
 * eine vom Zeitplan gestartete Instanz offen ist. Von Hand gestartete Instanzen zählen nicht (Nr. 86 Punkt 6).
 * Übersprungen wird, wenn der Lauf abgeschaltet ist, seine Eigentümerin ihn nicht mehr nutzen darf (Konto inaktiv, Recht
 * *Eigene Automatisierungen* verloren) oder schon eine Instanz offen ist. Die Arbeit treibt danach der Scheduler bzw.
 * der Web-Cron (Nr. 23); mit einer Vorschau wartet die Instanz oder läuft durch (`schedule.preview`).
 *
 * Parameter: definition (UUID des Laufs).
 */
final readonly class ProcessStartTask implements TaskType
{
    public const string KEY = 'process_start';

    public const string PARAMETER = 'definition';

    public function __construct(private ProcessService $processes) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('tasks.types.process_start');
    }

    public function creatable(): bool
    {
        return true;
    }

    public function parameterFields(): array
    {
        return [
            Select::make(self::PARAMETER)
                ->label(__('tasks.fields.process'))
                ->helperText(__('tasks.fields.process_help'))
                // Läufe für alle in den Apps, in denen die Person Aufgaben einrichtet, nach App gruppiert; ein
                // persönlicher Lauf erscheint nur als Wert einer bestehenden Aufgabe (geplant an der Definition).
                ->options(static function (?string $state): array {
                    $user = auth()->user();
                    $apps = $user instanceof User ? [...AppPermissions::appIds($user, 'tasks.create'), ...AppPermissions::appIds($user, 'tasks.update')] : null;

                    return ProcessDefinition::query()->whereIn('kind', [ProcessFormat::RUN, ProcessFormat::PROCESS])->with('app')
                        ->where(static fn ($query) => $query->whereNull('owner_id')->when($state !== null, static fn ($query) => $query->orWhere('uuid', $state)))
                        ->when($apps !== null, static fn ($query) => $query->whereIn('app_id', $apps))
                        ->get()
                        // Ein Prozess an einem Datensatz startet beim Speichern bzw. aus einer Regel, nicht nach Zeitplan.
                        ->reject(static fn (ProcessDefinition $definition): bool => $definition->isProcess() && $definition->uuid !== $state
                            && ProcessTriggers::table($definition->latestVersion()?->document() ?? []) !== null)
                        ->groupBy(static fn (ProcessDefinition $definition): string => (string) ($definition->app?->displayName() ?? '–'))
                        ->sortKeys()
                        ->map(static fn ($definitions): array => $definitions->mapWithKeys(static fn (ProcessDefinition $definition): array => [$definition->uuid => self::definitionLabel($definition)])->sort()->all())
                        ->all();
                })
                ->searchable()
                ->required(),
        ];
    }

    public function describe(array $parameters): string
    {
        $definition = self::definition($parameters);

        return $definition === null ? __('tasks.missing_process') : self::definitionLabel($definition);
    }

    public function run(array $parameters): TaskResult
    {
        $definition = self::definition($parameters) ?? throw new BusinessRuleException(__('tasks.missing_process'), 'tasks.missing_process');
        $name = $definition->displayName();

        if (! $definition->is_active) {
            throw new TaskSkipped(__('tasks.results.process_inactive', ['name' => $name]));
        }

        if ($definition->isPersonal()) {
            $owner = $definition->owner;

            if ($owner === null || ! $owner->is_active) {
                throw new TaskSkipped(__('tasks.results.process_owner_inactive', ['name' => $name]));
            }

            if (! ProcessPermissions::canOwn($owner, $definition->app_id)) {
                throw new TaskSkipped(__('tasks.results.process_owner_right', ['name' => $name, 'user' => $owner->name]));
            }
        }

        // Ein Parameter „Datensatz“ hat keine Vorgabe (B-142 P1b.2): nur im Startdialog zu wählen.
        foreach ((array) ($definition->currentVersion()?->document()['params'] ?? []) as $param) {
            if (is_array($param) && ($param['type'] ?? null) === ProcessFormat::RECORD_PARAM) {
                throw new TaskSkipped(__('tasks.results.process_record_param', ['name' => $name, 'param' => (string) ($param['name'] ?? '?')]));
            }

            // Eine Person (B-272 W1) hat auch keine Vorgabe; als Pflicht ist sie nur im Startdialog zu wählen.
            if (is_array($param) && ($param['type'] ?? null) === ProcessFormat::PERSON_PARAM && ($param['required'] ?? false)) {
                throw new TaskSkipped(__('tasks.results.process_person_param', ['name' => $name, 'param' => (string) ($param['name'] ?? '?')]));
            }
        }

        if ($definition->isProcess() && ProcessTriggers::table($definition->currentVersion()?->document() ?? []) !== null) {
            throw new TaskSkipped(__('tasks.results.process_record', ['name' => $name]));
        }

        // Ein Prozess läuft mehrfach nebeneinander; der Zeitplan stapelt aber keine Instanzen (B-142 P3.4a).
        $open = $definition->isProcess()
            ? $definition->instances()->whereIn('status', ProcessInstance::OPEN)->where('origin', ProcessInstance::SCHEDULE)->with('user')->latest('id')->first()
            : $definition->openInstance();

        if ($open !== null) {
            throw new TaskSkipped(__('tasks.results.process_open', ['name' => $name, 'open' => $open->startedBy()]));
        }

        $instance = $this->processes->startScheduled($definition);

        return new TaskResult(
            __('tasks.results.process_start', ['name' => $name]),
            ['instance' => $instance->uuid, 'work' => $instance->work_item?->uuid],
        );
    }

    /** @param  array<string, mixed>  $parameters */
    public static function definition(array $parameters): ?ProcessDefinition
    {
        $uuid = $parameters[self::PARAMETER] ?? null;

        return is_string($uuid) && $uuid !== '' ? ProcessDefinition::query()->whereIn('kind', [ProcessFormat::RUN, ProcessFormat::PROCESS])->where('uuid', $uuid)->first() : null;
    }

    private static function definitionLabel(ProcessDefinition $definition): string
    {
        return $definition->isPersonal()
            ? __('tasks.describe_type.process_personal', ['name' => $definition->displayName(), 'user' => $definition->owner->name ?? '–'])
            : $definition->displayName();
    }
}
