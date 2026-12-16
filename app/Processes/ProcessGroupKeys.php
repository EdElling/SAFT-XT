<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\ProcessGroup;

/**
 * Schlüssel (UUID) der Gruppen je Kennung, je Request einmal gelesen (B-273 W4, ARCHITECTURE Nr. 108): Das Startrecht
 * einer Gruppe heisst `processes.group.<uuid>`; `ProcessPermissions::canStart` fragt es für jede Definition mit Gruppe,
 * auch in Listen. So bleibt die Zahl der Abfragen fest. `ProcessGroup` verwirft den Stand beim Speichern und Löschen.
 */
final class ProcessGroupKeys
{
    /** @var array<int, string>|null */
    private ?array $keys = null;

    public function flush(): void
    {
        $this->keys = null;
    }

    public function of(int $groupId): ?string
    {
        $this->keys ??= ProcessGroup::query()->pluck('uuid', 'id')
            ->mapWithKeys(static fn (mixed $uuid, mixed $id): array => [(int) $id => (string) $uuid])->all();

        return $this->keys[$groupId] ?? null;
    }
}
