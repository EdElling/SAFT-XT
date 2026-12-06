<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\CustomTable;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Support\AppLocale;
use Filament\Forms\Components\Hidden;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filter „Treffer eines Laufs“ der Datenansicht (ARCHITECTURE Nr. 52, 53): beschränkt die Liste auf die eingefrorene
 * Trefferliste einer Instanz (process_instances.hits). Gesetzt wird er nur als vorübergehende Ansicht über die Adresse
 * ?process=<uuid> (DynamicDataPage::urlFor()), nach dem Muster von BulkChangeFilter; so öffnet der Sprunglink auch
 * gemischte und nur-PHP-Auswahlen. Die Instanz muss die Person sehen dürfen (ProcessInstancePolicy) und zur Tabelle
 * passen; die Zeilenrechte der Person gelten weiter, Treffer ohne Leserecht erscheinen also nicht.
 */
final class ProcessHitsFilter
{
    /** Name des Filters; mit Unterstrich, damit er nie mit einem Feldnamen zusammenfällt. */
    public const string NAME = '_process';

    public static function make(CustomTable $table): Filter
    {
        $instances = [];
        $instance = static function (mixed $uuid) use ($table, &$instances): ?ProcessInstance {
            $key = is_string($uuid) ? $uuid : '';

            if ($key === '') {
                return null;
            }

            // Einmal je Anfrage nachschlagen (Abfrage und Kärtchen fragen beide); false = nicht gefunden.
            $instances[$key] ??= self::instance($table, $key) ?? false;

            return $instances[$key] ?: null;
        };

        return Filter::make(self::NAME)
            ->schema([Hidden::make('instance')])
            ->query(static function (Builder $query, array $data) use ($instance): Builder {
                if (blank($data['instance'] ?? null)) {
                    return $query;
                }

                $found = $instance($data['instance']);

                // Bei der Vorgabe APP_DATA_BULK_MAX (5'000) weit unter der Grenze der Parameter je Abfrage.
                return $query->whereIn($query->getModel()->getQualifiedKeyName(), $found === null ? [] : array_keys($found->hitVersions()));
            })
            ->indicateUsing(static function (array $data) use ($instance): array {
                $found = blank($data['instance'] ?? null) ? null : $instance($data['instance']);

                return $found === null ? [] : [
                    Indicator::make(__('processes.ui.filter.indicator', [
                        'name' => $found->process_definition?->displayName() ?? '–',
                        'when' => AppLocale::dateTime($found->started_at) ?? '—',
                        'count' => count($found->hitVersions()),
                    ])),
                ];
            });
    }

    /** Instanz mit Treffern in dieser Tabelle, die die angemeldete Person sieht; sonst null. */
    public static function instance(CustomTable $table, string $uuid): ?ProcessInstance
    {
        $user = auth()->user();
        $found = ProcessInstance::query()->with('process_definition')->where('uuid', $uuid)->first();

        return $found !== null && $user instanceof User && $user->can('view', $found) && $found->hitTable() === $table->name ? $found : null;
    }

    /**
     * Filterstand der vorübergehenden Ansicht.
     *
     * @return array<string, mixed>
     */
    public static function state(ProcessInstance $instance): array
    {
        return [self::NAME => ['instance' => $instance->uuid]];
    }
}
