<?php

declare(strict_types=1);

namespace App\Processes;

use App\DynamicData\CustomTableLookup;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Processes\References\ProcessReferences;
use App\Processes\References\ReferenceSet;
use Illuminate\Database\Eloquent\Builder;

/**
 * Nutzungen von Feldern und Tabellen durch Regeln, Läufe und Prozesse (B-142 P5.2, ARCHITECTURE Nr. 98, PROCESSES.md
 * §7.5; übernimmt die Nutzungen der Versionen aus P3.4b, Nr. 90). Was eine Definition nutzt, meldet der Prüfer
 * (ProcessReferences); erhoben wird bei Bedarf, nichts gespeichert.
 *
 * Es zählen je Definition der App die aktuelle (freigegebene) Version, die neueste Entwurfsversion, wenn sie neuer ist,
 * und ältere Versionen mit offenen Instanzen, dazu offene, freigegebene flüchtige Instanzen (Assistent). Geprüft wird
 * mit der Tabelle und allen ihren Feldern als aktiv, so zeigen sich auch Nutzungen deaktivierter Felder.
 *
 * - of(): Reiter „Verwendet in“ und Warnung beim Löschen
 * - blockingField()/blockingTable(): Löschen gesperrt durch die aktuelle Version einer Definition für alle, die aktiv ist
 *   oder nur durch SAFT inaktiv wurde (Nr. 83), durch Versionen mit offenen Instanzen und durch flüchtige Instanzen;
 *   Entwürfe, bewusst deaktivierte und persönliche Definitionen warnen nur (warningsForField())
 * - ofPeople(): wo Personen fest als Empfänger genannt sind (`to.users`, B-292, Nr. 114)
 * - renamePlan()/applyRename(): Umbenennen eines Felds führt die Dokumente in place nach (keine neue Version, die
 *   Freigabe bleibt, weil die Wirkung gleich bleibt); ein danach ungültiges Dokument bleibt unverändert (Nr. 83 greift)
 */
final readonly class ProcessUsages
{
    public const string CURRENT = 'current';

    public const string DRAFT = 'draft';

    public const string OPEN = 'open';

    public const string ADHOC = 'adhoc';

    public function __construct(private CustomTableLookup $lookup, private ProcessValidator $validator, private FixedRecipients $recipients) {}

    /** @return list<ProcessUsage> Nutzungen der Tabelle oder ihrer Felder, je Definition bzw. Instanz eine */
    public function of(CustomTable $table): array
    {
        $usages = [];

        foreach ($this->subjects((int) $table->app_id) as $subject) {
            $set = $this->references($subject, $table);

            if (! $this->uses($set, $subject, $table)) {
                continue;
            }

            $key = $subject['instance'] !== null ? 'i'.$subject['instance']->id : 'd'.$subject['definition']?->id;
            $usage = $usages[$key] ?? new ProcessUsage($subject['definition'], $subject['instance']);
            $usages[$key] = $usage->with($subject['role'], (int) $subject['version'], $subject['open'], $set->fieldsOf((string) $table->name));
        }

        return array_values($usages);
    }

    /**
     * Definitionen, die Personen fest als Empfänger nennen (`to.users`, B-292). Nur Definitionen für alle: Persönliche und
     * Vorschläge des Assistenten dürfen niemanden fest nennen. Geprüft werden nur Dokumente, die eine der IDs enthalten.
     *
     * „Einziger Empfänger“ gilt für die Personen zusammen: Fallen alle gewählten weg, bleibt in dem Baustein niemand.
     *
     * @param  list<int>  $ids
     * @param  list<int>|null  $appIds  null: alle Apps
     * @return array<int, list<PersonUsage>> Person => Nutzungen
     */
    public function ofPeople(array $ids, ?array $appIds = null): array
    {
        $usages = array_fill_keys($ids, []);
        $apps = ProcessDefinition::query()->whereNull('owner_id')
            ->when($appIds !== null, static fn (Builder $query): Builder => $query->whereIn('app_id', $appIds))
            ->distinct()->orderBy('app_id')->pluck('app_id')->filter()->map(static fn (mixed $id): int => (int) $id)->all();

        foreach ($apps as $appId) {
            foreach ($this->subjects($appId) as $subject) {
                $definition = $subject['definition'];
                $named = $definition === null || $definition->isPersonal() ? [] : array_intersect($ids, FixedRecipients::all($subject['document']));

                if ($definition === null || $named === []) {
                    continue;
                }

                [, $set] = app(ProcessReferences::class)->collect(fn (): ProcessValidation => $this->validate($subject));

                foreach ($named as $id) {
                    $places = $this->places($id, $ids, $appId, $subject, $set);
                    $usage = $usages[$id][$definition->id] ?? new PersonUsage(new ProcessUsage($definition, null));
                    $usages[$id][$definition->id] = $usage->with($subject['role'], $subject['version'], $subject['open'], $places);
                }
            }
        }

        return array_map(array_values(...), $usages);
    }

    /**
     * Bausteine eines Dokuments, die die Person nennen. Erreicht der Prüfer den Baustein nicht (ungültiger Entwurf), bleibt
     * eine Stelle ohne Angaben: Genannt ist die Person trotzdem.
     *
     * @param  list<int>  $leaving
     * @param  array<string, mixed>  $subject
     * @return list<PersonPlace>
     */
    private function places(int $id, array $leaving, int $appId, array $subject, ReferenceSet $set): array
    {
        $places = [];
        $definition = $subject['definition'];
        $live = $subject['role'] === self::OPEN || ($subject['role'] === self::CURRENT && $definition->is_active);

        foreach ($set->peopleBlocks() as ['block' => $block, 'table' => $table]) {
            $to = (array) $block['to'];
            $fixed = FixedRecipients::ids($to);

            if (! in_array($id, $fixed, true)) {
                continue;
            }

            $command = (string) ($block['command'] ?? $block['block'] ?? '');
            $sole = $live && array_diff(array_keys($to), [FixedRecipients::KEY]) === []
                && $this->recipients->keep(array_values(array_diff($fixed, $leaving)), $appId, $table) === [];
            $places[] = new PersonPlace(
                $command,
                $table,
                $live,
                $this->recipients->keep([$id], $appId, $table) !== [],
                $sole,
                // Ohne Empfänger scheitern E-Mail und Aufgabe, eine Regel hält damit das Speichern auf (B-307).
                $sole && $definition->isRule() && in_array($command, [ProcessFormat::MAIL, ProcessFormat::TASK], true),
            );
        }

        return $places === [] ? [new PersonPlace('', null, $live, $this->recipients->keep([$id], $appId, null) !== [], false, false)] : $places;
    }

    /** Meldung, wenn eine Definition das (deaktivierte) Feld so nutzt, dass es nicht gelöscht werden darf; sonst null. */
    public function blockingField(CustomField $field): ?string
    {
        $table = $field->custom_table;

        return $table === null ? null : $this->blocking($table, (string) $field->name);
    }

    public function blockingTable(CustomTable $table): ?string
    {
        return $this->blocking($table, null);
    }

    /** @return list<string> Definitionen, die das Feld nutzen, ohne das Löschen zu sperren (für die Warnung im Dialog) */
    public function warningsForField(CustomField $field): array
    {
        $table = $field->custom_table;
        $names = [];

        foreach ($table === null ? [] : $this->subjects((int) $table->app_id) as $subject) {
            if (! $this->blocks($subject) && $this->references($subject, $table)->usesField((string) $table->name, (string) $field->name)) {
                $names[$this->displayName($subject)] = true;
            }
        }

        return array_keys($names);
    }

    /**
     * Vor dem Umbenennen (das Schema hat noch den alten Namen): die Änderungen je Dokument.
     *
     * @return list<array{subject: array<string, mixed>, set: ReferenceSet, valid: bool}>
     */
    public function renamePlan(CustomTable $table, string $from, string $to): array
    {
        $plan = [];
        $documents = [];

        foreach ($this->subjects((int) $table->app_id) as $subject) {
            $target = $subject['instance'] ?? $subject['model'];
            $marker = $target::class.'#'.$target->getKey();

            // Eine Version kann zugleich aktuell und die einer offenen Instanz sein: einmal je Dokument.
            if (isset($documents[$marker]) || ! str_contains((string) json_encode($subject['document'], JSON_UNESCAPED_UNICODE), $from)) {
                continue;
            }

            $documents[$marker] = true;
            [$validation, $set] = app(ProcessReferences::class)->collect(fn (): ProcessValidation => $this->validate($subject), [(string) $table->name, $from, $to]);
            $valid = $validation->ok();

            if ($set->changes()) {
                $plan[] = ['subject' => $subject, 'set' => $set, 'valid' => $valid];
            }
        }

        return $plan;
    }

    /**
     * Nach dem Umbenennen: Dokumente nachführen, wenn sie danach gültig sind oder es schon vorher nicht waren.
     *
     * @param  list<array{subject: array<string, mixed>, set: ReferenceSet, valid: bool}>  $plan
     * @return int Zahl der nachgeführten Dokumente
     */
    public function applyRename(array $plan): int
    {
        $count = 0;

        foreach ($plan as ['subject' => $subject, 'set' => $set, 'valid' => $valid]) {
            $document = $set->apply($subject['document']);

            if ($valid && ! $this->validate([...$subject, 'document' => $document])->ok()) {
                continue;
            }

            $target = $subject['instance'] ?? $subject['model'];
            $target->forceFill(['definition' => $document])->save();
            $count++;
        }

        return $count;
    }

    private function blocking(CustomTable $table, ?string $field): ?string
    {
        $name = $field ?? (string) $table->name;
        $prefix = $field === null ? 'table_' : '';

        foreach ($this->subjects((int) $table->app_id) as $subject) {
            if (! $this->blocks($subject)) {
                continue;
            }

            $set = $this->references($subject, $table);

            if (! ($field === null ? $this->uses($set, $subject, $table) : $set->usesField((string) $table->name, $field))) {
                continue;
            }

            return match ($subject['role']) {
                self::ADHOC => __("tables.errors.{$prefix}used_by_adhoc_instance", ['name' => $name, 'process' => $this->displayName($subject)]),
                self::OPEN => trans_choice("tables.errors.{$prefix}used_by_open_instances", $subject['open'], ['name' => $name, 'process' => $this->displayName($subject), 'version' => $subject['version'], 'count' => $subject['open']]),
                default => __("tables.errors.{$prefix}used_by_definition", ['name' => $name, 'process' => $this->displayName($subject), 'version' => $subject['version']]),
            };
        }

        return null;
    }

    /**
     * Sperrt diese Nutzung das Löschen? Offene Instanzen immer; die aktuelle Version einer Definition für alle, wenn
     * sie aktiv ist oder SAFT sie wegen der Freigabe deaktiviert hat.
     *
     * @param  array<string, mixed>  $subject
     */
    private function blocks(array $subject): bool
    {
        $definition = $subject['definition'];

        return match ($subject['role']) {
            self::ADHOC, self::OPEN => true,
            self::CURRENT => $definition instanceof ProcessDefinition && ! $definition->isPersonal() && ($definition->is_active || $definition->approvalInvalid()),
            default => false,
        };
    }

    /**
     * Verweise eines Dokuments, mit der Tabelle und allen Feldern als aktiv geprüft.
     *
     * @param  array<string, mixed>  $subject
     */
    private function references(array $subject, CustomTable $table): ReferenceSet
    {
        $text = (string) json_encode($subject['document'], JSON_UNESCAPED_UNICODE);
        $pretended = CustomTable::query()->with('fields')->find($table->id);

        // Vorfilter: Ohne den Namen der Tabelle oder eines ihrer Felder im Text nutzt das Dokument sie nicht.
        if ($pretended === null || ! collect([(string) $table->name, ...$pretended->fields->pluck('name')->all()])->contains(static fn (string $name): bool => str_contains($text, $name))) {
            return new ReferenceSet;
        }

        $pretended->is_active = true;
        $pretended->fields->each(static fn (CustomField $f): bool => $f->is_active = true);
        [$validation, $set] = $this->lookup->pretending($pretended, fn (): array => app(ProcessReferences::class)->collect(fn (): ProcessValidation => $this->validate($subject)));

        // Tabellen der abgeleiteten Wirkung (Lesen der Auswahl, Ziele der Befehle) nennt die Definition ebenfalls.
        foreach ($validation->derivedEffect()->toArray() as $item) {
            if (is_string($item['table'] ?? null)) {
                $set->add($item['table']);
            }
        }

        return $set;
    }

    /** @param  array<string, mixed>  $subject */
    private function uses(ReferenceSet $set, array $subject, CustomTable $table): bool
    {
        $trigger = (array) ($subject['document']['trigger'] ?? []);

        return $set->usesTable((string) $table->name) || ($trigger['table'] ?? null) === $table->name;
    }

    /** @param  array<string, mixed>  $subject */
    private function validate(array $subject): ProcessValidation
    {
        $definition = $subject['definition'];

        return $this->validator->validate(
            $subject['document'],
            (int) $subject['app'],
            $definition instanceof ProcessDefinition && $definition->isPersonal(),
            proposal: $subject['role'] === self::ADHOC,
        );
    }

    /** @param  array<string, mixed>  $subject */
    private function displayName(array $subject): string
    {
        return $subject['instance'] instanceof ProcessInstance ? $subject['instance']->displayName() : (string) $subject['definition']?->displayName();
    }

    /**
     * Dokumente der App, die zählen.
     *
     * @return list<array{role: string, app: int, definition: ?ProcessDefinition, model: ProcessVersion|ProcessInstance, instance: ?ProcessInstance, version: int, open: int, document: array<string, mixed>}>
     */
    private function subjects(int $appId): array
    {
        $open = ProcessInstance::query()->where('app_id', $appId)->whereIn('status', ProcessInstance::OPEN)->get();
        $openByVersion = $open->whereNotNull('process_version_id')->countBy('process_version_id');
        $subjects = [];

        $definitions = ProcessDefinition::query()->where('app_id', $appId)->with('versions')->orderBy('id')->get();

        foreach ($definitions as $definition) {
            $versions = $definition->versions->sortBy('version');
            $current = $definition->current_version === null ? null : $versions->firstWhere('version', $definition->current_version);
            $latest = $versions->last();

            foreach ($versions as $version) {
                $role = match (true) {
                    $current !== null && $version->is($current) => self::CURRENT,
                    $latest !== null && $version->is($latest) && $version->version > (int) $current?->version => self::DRAFT,
                    isset($openByVersion[$version->id]) => self::OPEN,
                    default => null,
                };

                if ($role !== null) {
                    $subjects[] = $this->subject($role, $appId, $definition, $version, null, (int) $version->version, (int) ($openByVersion[$version->id] ?? 0), $version->document());
                }

                // Die aktuelle Version mit offenen Instanzen zählt zusätzlich als „offen“ (sperrt dann mit Instanzzahl).
                if ($role !== self::OPEN && $role !== null && isset($openByVersion[$version->id])) {
                    array_splice($subjects, count($subjects) - 1, 0, [$this->subject(self::OPEN, $appId, $definition, $version, null, (int) $version->version, (int) $openByVersion[$version->id], $version->document())]);
                }
            }
        }

        foreach ($open->whereNull('process_version_id')->whereNotNull('definition')->whereNotNull('approved_at')->sortBy('id') as $instance) {
            $subjects[] = $this->subject(self::ADHOC, $appId, null, $instance, $instance, 0, 1, $instance->document());
        }

        return $subjects;
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array{role: string, app: int, definition: ?ProcessDefinition, model: ProcessVersion|ProcessInstance, instance: ?ProcessInstance, version: int, open: int, document: array<string, mixed>}
     */
    private function subject(string $role, int $appId, ?ProcessDefinition $definition, ProcessVersion|ProcessInstance $model, ?ProcessInstance $instance, int $version, int $open, array $document): array
    {
        return ['role' => $role, 'app' => $appId, 'definition' => $definition, 'model' => $model, 'instance' => $instance, 'version' => $version, 'open' => $open, 'document' => $document];
    }
}
