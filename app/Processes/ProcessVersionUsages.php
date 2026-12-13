<?php

declare(strict_types=1);

namespace App\Processes;

use App\DynamicData\CustomTableLookup;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;

/**
 * Nutzungen der Versionen (B-142 P3.4b, ARCHITECTURE Nr. 90, PROCESSES.md §7.5): Ein Feld oder eine Tabelle, die eine
 * Version mit offenen Instanzen nutzt, lässt sich nicht löschen – auch eine ältere Version als die aktuelle, denn eine
 * Instanz läuft mit der Version zu Ende, mit der sie gestartet wurde.
 *
 * Gelöscht wird nur Deaktiviertes; das Deaktivieren macht die Freigabe ungültig und hält die Instanzen fest (Nr. 83),
 * lässt sich aber zurücknehmen. Deshalb fragt die Prüfung den ProcessValidator: Eine Version nutzt das Feld, wenn sie
 * jetzt ungültig ist und gültig wäre, wäre es aktiv. Die allgemeinen Nutzungen im Table-Designer (Umbenennen führt
 * nach, Reiter „Verwendet in“) folgen mit P5.
 */
final readonly class ProcessVersionUsages
{
    public function __construct(private CustomTableLookup $lookup, private ProcessValidator $validator) {}

    /**
     * Erste Version mit offenen Instanzen, die das (deaktivierte) Feld nutzt.
     *
     * @return array{name: string, version: int, instances: int}|null
     */
    public function usingField(CustomField $field): ?array
    {
        $table = CustomTable::query()->with('fields')->find($field->custom_table_id);
        $pretended = $table?->fields->firstWhere('id', $field->id);

        if ($table === null || $pretended === null) {
            return null;
        }

        $pretended->is_active = true;

        return $this->using($table, [(string) $table->name, (string) $field->name]);
    }

    /**
     * Erste Version mit offenen Instanzen, die die (deaktivierte) Tabelle nutzt.
     *
     * @return array{name: string, version: int, instances: int}|null
     */
    public function usingTable(CustomTable $table): ?array
    {
        $pretended = CustomTable::query()->with('fields')->find($table->id);

        if ($pretended === null) {
            return null;
        }

        $pretended->is_active = true;

        return $this->using($pretended, [(string) $table->name]);
    }

    /**
     * @param  CustomTable  $pretended  die Tabelle, wie sie mit dem aktiven Feld bzw. aktiv wäre (nicht gespeichert)
     * @param  list<string>  $names  Namen, die eine Version nennen muss, um in Frage zu kommen
     * @return array{name: string, version: int, instances: int}|null
     */
    private function using(CustomTable $pretended, array $names): ?array
    {
        // Offene Instanzen sind wenige; gezählt wird hier statt in der Datenbank (kein Raw-SQL).
        $open = ProcessInstance::query()->whereIn('status', ProcessInstance::OPEN)->whereNotNull('process_version_id')
            ->pluck('process_version_id')->countBy();

        foreach (ProcessVersion::query()->with('process_definition')->whereKey($open->keys()->all())->orderBy('id')->get() as $version) {
            $definition = $version->process_definition;
            $document = $version->document();
            $text = (string) json_encode($document, JSON_UNESCAPED_UNICODE);

            if ($definition === null || array_filter($names, static fn (string $name): bool => ! str_contains($text, $name)) !== []) {
                continue;
            }

            $personal = $definition->isPersonal();

            if ($this->validator->validate($document, (int) $definition->app_id, $personal)->ok()) {
                continue;
            }

            if ($this->lookup->pretending($pretended, fn (): bool => $this->validator->validate($document, (int) $definition->app_id, $personal)->ok())) {
                return ['name' => $definition->displayName(), 'version' => (int) $version->version, 'instances' => (int) $open[$version->id]];
            }
        }

        return null;
    }
}
