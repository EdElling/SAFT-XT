<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\ProcessGroup as BaseProcessGroup;
use App\Models\Concerns\BelongsToApp;
use App\Models\Concerns\HasAuditLog;
use App\Models\Concerns\HasStableKey;
use App\Models\Concerns\HasTranslatedAttributes;
use App\Processes\ProcessGroupKeys;
use App\Processes\StartableDefinitions;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Gruppe der Läufe und Prozesse einer App (B-273 W3, ARCHITECTURE Nr. 107, WORKFLOWS.md §5): ordnet die Kacheln der
 * Seite „Automatisierung“ und die Listen. Eine Definition gehört zu höchstens einer Gruppe; ohne Gruppe steht sie unter
 * „Weitere“. Stabiler Schlüssel `uuid` für `saft-app/1`. Löschen lässt die Definitionen ohne Gruppe weiterlaufen.
 *
 * Startrecht je Gruppe (B-273 W4, ARCHITECTURE Nr. 108): `processes.group.<uuid>`, angelegt mit der Gruppe, entfernt mit
 * ihr. Es kommt zum Recht je Definition hinzu (additiv, WORKFLOWS.md Frage 5); geprüft nur in
 * `ProcessPermissions::canStart`. Umbenennen ändert nichts, weil der Name nicht im Schlüssel steht.
 */
class ProcessGroup extends BaseProcessGroup
{
    public const string START_PERMISSION_PREFIX = 'processes.group.';

    use BelongsToApp;
    use HasAuditLog;
    use HasStableKey;
    use HasTranslatedAttributes;

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    protected static function booted(): void
    {
        // Über Eloquent leeren statt über den Fremdschlüssel, damit das Protokoll der Definitionen den Wegfall zeigt.
        static::deleting(static function (self $group): void {
            ProcessDefinition::query()->where('process_group_id', $group->id)->get()
                ->each(static fn (ProcessDefinition $definition): bool => $definition->update(['process_group_id' => null]));
        });
        static::saved(static function (self $group): void {
            Permission::findOrCreate($group->startPermission(), 'web');
            self::flushPermissions();
        });
        static::deleted(static function (self $group): void {
            Permission::query()->where('name', $group->startPermission())->delete();
            self::flushPermissions();
        });
    }

    private static function flushPermissions(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        app(ProcessGroupKeys::class)->flush();
        app(StartableDefinitions::class)->flush();
    }

    /** Startrecht der Gruppe: „Gruppe starten: <Name>“. */
    public function startPermission(): string
    {
        return self::START_PERMISSION_PREFIX.$this->uuid;
    }

    /** Adressen der Oberfläche über die UUID (Resource mit recordRouteKeyName uuid), nicht über die fortlaufende ID. */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function displayName(): string
    {
        return (string) $this->getTranslation('name', app()->getLocale());
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
