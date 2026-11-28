<?php

declare(strict_types=1);

namespace App\Apps\Backup;

use App\Models\Activity;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use App\Work\Types\AppRestoreWork;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Wer in einer App geschrieben hat, aus dem Änderungsprotokoll (B-141 W2, BACKUP_RESTORE.md §5): „Änderungen seit der
 * Sicherung“ je Person und Tabelle für die Vorschau und „zuletzt geschrieben“ für die Bestätigung. Gezählt wird mit dem
 * Query Builder über die Paare Person/Tabelle (portabel, ohne Aggregat-SQL). Einträge des Laufs, der die App
 * wiederherstellt, gehören zur App, nicht zu einem Datensatz, und zählen nicht mit.
 */
final class AppActivity
{
    /** „Zuletzt geschrieben“: so viele Minuten zurück. */
    public const int RECENT_MINUTES = 15;

    /**
     * @param  list<string>  $tables  interne Tabellennamen der App
     * @return list<array{who: string, table: string, count: int, last: string}> meiste Änderungen zuerst
     */
    public static function since(array $tables, CarbonInterface $since): array
    {
        if ($tables === []) {
            return [];
        }

        $labels = CustomTable::query()->whereIn('name', $tables)->pluck('label', 'name')->all();
        $types = array_map(static fn (string $name): string => DynamicRecord::MORPH_PREFIX.$name, $tables);
        $base = static fn () => Activity::query()->whereIn('subject_type', $types)->where('created_at', '>=', $since);
        $pairs = $base()->distinct()->get(['causer_id', 'subject_type']);
        $names = User::query()->whereIn('id', $pairs->pluck('causer_id')->filter()->unique()->all())->pluck('name', 'id')->all();
        $rows = [];

        foreach ($pairs as $pair) {
            $query = static fn () => $base()->where('subject_type', $pair->subject_type)
                ->when($pair->causer_id === null, static fn ($q) => $q->whereNull('causer_id'), static fn ($q) => $q->where('causer_id', $pair->causer_id));
            $table = substr((string) $pair->subject_type, strlen(DynamicRecord::MORPH_PREFIX));
            $rows[] = [
                'who' => $pair->causer_id === null ? __('apps.restore.system') : (string) ($names[$pair->causer_id] ?? __('apps.restore.deleted_user')),
                'table' => (string) ($labels[$table] ?? $table),
                'count' => $query()->count(),
                'last' => Carbon::parse((string) $query()->max('created_at'))->timezone(config('app.timezone'))->format('d.m.Y H:i'),
            ];
        }

        usort($rows, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        return $rows;
    }

    /**
     * @param  list<string>  $tables
     * @return list<array{who: string, table: string, count: int, last: string}>
     */
    public static function recent(array $tables): array
    {
        return self::since($tables, now()->subMinutes(self::RECENT_MINUTES));
    }

    /** Zeitpunkt der letzten Wiederherstellung einer Tabelle (für Rückgängig, Nr. 28 und 30); null = nie. */
    public static function lastRestore(CustomTable $table): ?Carbon
    {
        $key = 'saft.restored.'.$table->id;
        $attributes = request()->attributes;

        if (! $attributes->has($key)) {
            $at = Activity::query()->where('subject_type', $table->getMorphClass())->where('subject_id', $table->id)
                ->where('event', AppRestoreWork::LOG_EVENT)->max('created_at');
            $attributes->set($key, $at === null ? null : Carbon::parse((string) $at));
        }

        return $attributes->get($key);
    }
}
