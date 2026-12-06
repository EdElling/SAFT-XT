<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\ProcessDefinition as BaseProcessDefinition;
use App\Models\Concerns\BelongsToApp;
use App\Models\Concerns\HasAuditLog;
use App\Models\Concerns\HasStableKey;
use App\Models\Concerns\HasTranslatedAttributes;
use App\Processes\ProcessPermissions;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Gespeicherte Definition `saft-process/1` einer App (ARCHITECTURE Nr. 48, PROCESSES.md §7.2): Schlüssel, Art, Name je
 * Sprache, aktiv und die aktuelle (freigegebene) Version. Der Inhalt steht in den Versionen. Starten darf, wer das Recht
 * je Definition `processes.run.<key>` oder *Prozesse: verwalten* in der App hat.
 */
class ProcessDefinition extends BaseProcessDefinition
{
    use BelongsToApp;
    use HasAuditLog;
    use HasStableKey;
    use HasTranslatedAttributes;

    /** Recht je Definition (App-Recht, PermissionScopes „processes.“). */
    public const string RUN_PERMISSION_PREFIX = 'processes.run.';

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    protected static function booted(): void
    {
        static::saved(static fn (self $definition) => ProcessPermissions::sync($definition));
        static::deleted(static fn (self $definition) => ProcessPermissions::remove($definition));
    }

    /** Name in der Sprache der Anwendung (Rückfallkette), wie App::displayName(). */
    public function displayName(): string
    {
        return (string) $this->getTranslation('name', app()->getLocale());
    }

    public function runPermission(): string
    {
        return self::RUN_PERMISSION_PREFIX.$this->key;
    }

    /** @return HasMany<ProcessVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(ProcessVersion::class)->orderBy('version');
    }

    /** @return HasMany<ProcessInstance, $this> */
    public function instances(): HasMany
    {
        return $this->hasMany(ProcessInstance::class);
    }

    /** Version, mit der gestartet wird (freigegeben), sonst null. */
    public function currentVersion(): ?ProcessVersion
    {
        return $this->current_version === null ? null : $this->versions()->where('version', $this->current_version)->first();
    }

    /** Neueste Version (Entwurf oder freigegeben). */
    public function latestVersion(): ?ProcessVersion
    {
        return $this->hasMany(ProcessVersion::class)->orderByDesc('version')->first();
    }

    /** Läuft eine Instanz (auch wartend oder angehalten)? Eine Definition läuft höchstens einmal gleichzeitig (§8.4). */
    public function hasOpenInstance(): bool
    {
        return $this->instances()->whereIn('status', ProcessInstance::OPEN)->exists();
    }
}
