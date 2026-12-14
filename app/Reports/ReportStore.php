<?php

declare(strict_types=1);

namespace App\Reports;

use App\Models\Report;
use App\Models\User;

/**
 * Der eine Schreibweg für gespeicherte Auswertungen (B-142 P4.4, ARCHITECTURE Nr. 94): Editor (ReportDesigner),
 * „Duplizieren“ in der Liste und die Befehle `report.create`, `report.update`, `report.delete`. Der Aufbau wird vor dem
 * Speichern aufgelöst wie beim Ausführen; mit einer Person einschliesslich ihrer Leserechte, ohne Person (deklarierte
 * Wirkung) nur auf Gültigkeit. Rechte (Policy bzw. Freigabe) prüft der Aufrufer; das Änderungsprotokoll schreibt das
 * Model (HasAuditLog).
 *
 * „App gestalten“ legt Auswertungen weiter als Teil eines Änderungsplans an (ChangeExecutor, Nr. 71).
 */
final readonly class ReportStore
{
    public function __construct(private ReportRunner $runner) {}

    /**
     * Aufbau prüfen.
     *
     * @param  array<string, mixed>  $definition
     *
     * @throws InvalidReportException
     */
    public function check(array $definition, ?User $user, bool $declared = false): ReportDefinition
    {
        $object = ReportDefinition::fromArray($definition);
        $declared ? $this->runner->resolveDeclared($object) : $this->runner->resolve($object, $user);

        return $object;
    }

    /**
     * @param  array{name: string, description?: string|null, is_shared?: bool, definition: array<string, mixed>}  $data
     *
     * @throws InvalidReportException
     */
    public function create(array $data, ?User $owner, ?User $checkAs, bool $declared = false): Report
    {
        $definition = $this->check($data['definition'], $checkAs, $declared);

        return Report::query()->create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_shared' => (bool) ($data['is_shared'] ?? false),
            'definition' => $definition->toArray(),
            'owner_id' => $owner?->id,
        ]);
    }

    /**
     * Nur die genannten Eigenschaften ändern (name, description, is_shared, definition).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidReportException
     */
    public function update(Report $report, array $data, ?User $checkAs, bool $declared = false): Report
    {
        $data = array_intersect_key($data, array_flip(['name', 'description', 'is_shared', 'definition']));

        if (array_key_exists('definition', $data)) {
            $data['definition'] = $this->check((array) $data['definition'], $checkAs, $declared)->toArray();
        }

        $report->update($data);

        return $report;
    }

    public function delete(Report $report): void
    {
        $report->delete();
    }

    /** Kopie unter neuem Namen, nicht geteilt, der Person gehörend (Liste „Duplizieren“). */
    public function duplicate(Report $report, string $name, ?User $owner): Report
    {
        return Report::query()->create([
            'name' => $name,
            'description' => $report->description,
            'definition' => $report->definition,
            'owner_id' => $owner?->id,
            'is_shared' => false,
        ]);
    }
}
