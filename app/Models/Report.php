<?php

declare(strict_types=1);

namespace App\Models;

use App\Apps\AppPermissions;
use App\Auth\RoleSimulation;
use App\Models\Base\Report as BaseReport;
use App\Models\Concerns\BelongsToApp;
use App\Models\Concerns\HasAuditLog;
use App\Models\Concerns\HasStableKey;
use App\Reports\ReportDefinition;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Gespeicherte Auswertung. Privat (nur Ersteller) oder geteilt; ausgeführt wird immer mit den
 * Datenrechten der aufrufenden Person (siehe ReportRunner).
 */
class Report extends BaseReport
{
    use BelongsToApp;
    use HasAuditLog;
    use HasStableKey;

    protected static function booted(): void
    {
        // Eine Auswertung gehört zur App ihrer Grundtabelle (B-107).
        static::saving(static function (self $report): void {
            $base = (int) (((array) $report->definition)['base'] ?? 0);
            $appId = $base > 0 ? CustomTable::query()->whereKey($base)->value('app_id') : null;

            if ($appId !== null) {
                $report->app_id = (int) $appId;
            }
        });
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function definitionObject(): ReportDefinition
    {
        return ReportDefinition::fromArray((array) $this->definition);
    }

    /** Während der „Ansicht als Rolle“ besitzt niemand eine Auswertung (andere Person mit den Rollen). */
    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $this->owner_id === $user->id && ! app(RoleSimulation::class)->isActive();
    }

    /**
     * Auswertung über ihren stabilen Schlüssel (B-142 P4.2): Ein Wert, der keine UUID ist, trifft keine, statt die
     * Abfrage auf einer UUID-Spalte (PostgreSQL) scheitern zu lassen.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function keyed(Builder $query, mixed $uuid): void
    {
        if (is_string($uuid) && Str::isUuid($uuid)) {
            $query->where('uuid', $uuid);
        } else {
            $query->whereIn($this->getKeyName(), []);
        }
    }

    /**
     * Eigene und geteilte Auswertungen (ob sie ausführbar sind, entscheiden die Datenrechte).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        // Fremde, nicht geteilte Auswertungen mit reports.update – je App (B-187 A1, Nr. 60).
        if (AppPermissions::can($user, 'reports.update', null)) {
            return;
        }

        $apps = AppPermissions::appIds($user, 'reports.update');
        $own = ! app(RoleSimulation::class)->isActive();

        $query->where(fn (Builder $q) => $q->where('is_shared', true)
            ->when($own, fn (Builder $q) => $q->orWhere('owner_id', $user->id))
            ->when($apps !== [], fn (Builder $q) => $q->orWhereIn('app_id', $apps)));
    }
}
