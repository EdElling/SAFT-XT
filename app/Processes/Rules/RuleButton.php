<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\DynamicData\DataAccess;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\RuleRun;
use App\Models\User;
use App\Processes\ProcessPermissions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;

/**
 * Knopf einer Regel (B-142 P2.4, RULES.md §4.1, PROCESSES.md Frage 40, ARCHITECTURE Nr. 82): eine Regel mit dem
 * Ereignis `manual` läuft für die gewählten Datensätze sofort, ohne Speichern, in **einer** Transaktion des Writers auf
 * beiden Verbindungen – alles oder nichts (Nutzerentscheid 11.12.2026). Je Datensatz die Befehle der Phase nachher mit der
 * deklarierten Wirkung der Freigabe; die Bedingung ist die Voraussetzung, Datensätze ohne sie werden übersprungen.
 *
 * - Rechte: Recht je Regel oder *Prozesse: verwalten* (ProcessPermissions::canPress()), dazu *sehen* auf die Tabelle;
 *   Datensätze nur, soweit die Person sie sieht (Lesestelle mit scope „person“), höchstens `dynamic_data.bulk_max`.
 * - Ein Klick hat eine Kennung `rule:<uuid>`; die Folgen erben sie. Eine Rücknahme gibt es noch nicht (Folge-Issue).
 * - Protokoll: `rule_runs` mit Auslöser `manual`, ausgeführt und übersprungen immer.
 */
final readonly class RuleButton
{
    public function __construct(
        private RecordWriter $writer,
        private RuleEngine $engine,
    ) {}

    /**
     * Regeln mit Knopf auf der Tabelle, die die Person ausführen darf.
     *
     * @return list<ProcessDefinition>
     */
    public static function available(CustomTable $table, ?User $user): array
    {
        if (! $user instanceof User || $table->isExternal() || ! DataAccess::allows($user, $table, 'view')) {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn (array $rule): ProcessDefinition => $rule['definition'], app(RuleRegistry::class)->buttons((int) $table->id)),
            static fn (ProcessDefinition $definition): bool => ProcessPermissions::canPress($user, $definition),
        ));
    }

    /**
     * @param  list<int|string>  $keys  gewählte Datensätze
     * @return array{executed: int, skipped: int}
     *
     * @throws AuthorizationException ohne Recht
     * @throws BusinessRuleException Regel nicht (mehr) aktiv, zu viele Datensätze, Fehler einer Regel (rollt alles zurück)
     */
    public function press(ProcessDefinition $definition, CustomTable $table, array $keys, User $user): array
    {
        if (! ProcessPermissions::canPress($user, $definition) || ! DataAccess::allows($user, $table, 'view')) {
            throw new AuthorizationException(__('rules.button.forbidden'));
        }

        $rule = collect(app(RuleRegistry::class)->buttons((int) $table->id))
            ->first(static fn (array $rule): bool => $rule['definition']->id === $definition->id);

        if ($rule === null) {
            throw new BusinessRuleException(__('rules.button.inactive', ['rule' => $definition->displayName()]), 'rules.button_inactive');
        }

        $keys = array_values(array_unique($keys));
        $max = (int) config('dynamic_data.bulk_max', 5000);

        if (count($keys) > $max) {
            throw new BusinessRuleException(__('rules.button.too_many', ['max' => $max]), 'rules.button_too_many');
        }

        $model = DynamicRecord::forTable($table);
        $records = [];

        // Lesestelle scope person (read-sites.json): nur, was die Person sieht; der Papierkorb bleibt aussen vor.
        foreach (array_chunk($keys, 1000) as $chunk) {
            foreach ($model->newQuery()->whereIn($model->getKeyName(), $chunk)->get() as $record) {
                $records[] = $record;
            }
        }

        $run = 'rule:'.Str::uuid();
        $counts = ['executed' => 0, 'skipped' => 0];

        $this->writer->batch(function () use ($records, $table, $rule, $run, &$counts): void {
            foreach ($records as $record) {
                $outcome = $this->engine->button($record, $table, $rule, $run);
                $counts[$outcome === RuleRun::EXECUTED ? 'executed' : 'skipped']++;
            }
        }, WriteOptions::ui()->withRun($run));

        return $counts;
    }
}
