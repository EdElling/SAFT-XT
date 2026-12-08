<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\ProcessDefinition as BaseProcessDefinition;
use App\Models\Concerns\BelongsToApp;
use App\Models\Concerns\HasAuditLog;
use App\Models\Concerns\HasStableKey;
use App\Models\Concerns\HasTranslatedAttributes;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessSchedule;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    /** Antrag „für alle“ offen (Nr. 66). */
    public const string REQUEST_OPEN = 'open';

    /** Antrag übernommen: die Verwaltung hat eine Kopie für alle angelegt (`request_result_id`). */
    public const string REQUEST_ACCEPTED = 'accepted';

    /** Antrag abgelehnt, mit Begründung (`request_reply`). */
    public const string REQUEST_DECLINED = 'declined';

    /** Antrag von der Eigentümerin zurückgezogen. */
    public const string REQUEST_WITHDRAWN = 'withdrawn';

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    protected static function booted(): void
    {
        static::saved(static fn (self $definition) => ProcessPermissions::sync($definition));
        static::deleted(static function (self $definition): void {
            ProcessPermissions::remove($definition);
            // Zeitplan (Aufgaben „Prozess starten“) geht mit dem Lauf (B-142 P1b.1).
            app(ProcessSchedule::class)->delete($definition);
        });
    }

    /** Name in der Sprache der Anwendung (Rückfallkette), wie App::displayName(). */
    /** Adressen der Oberfläche über die UUID (Resource mit recordRouteKeyName uuid), nicht über die fortlaufende ID. */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function displayName(): string
    {
        return (string) $this->getTranslation('name', app()->getLocale());
    }

    /** Persönlicher Lauf: gehört einer Person und läuft als sie (Nr. 51). */
    public function isPersonal(): bool
    {
        return $this->owner_id !== null;
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Lauf des Assistenten, aus dem dieser persönliche Lauf gespeichert wurde (B-051 P6a.1b).
     *
     * @return BelongsTo<ProcessInstance, $this>
     */
    public function sourceInstance(): BelongsTo
    {
        return $this->belongsTo(ProcessInstance::class, 'source_instance_id');
    }

    /**
     * Kopie für alle, die bei der Übernahme eines Antrags entstand (Nr. 66).
     *
     * @return BelongsTo<self, $this>
     */
    public function requestResult(): BelongsTo
    {
        return $this->belongsTo(self::class, 'request_result_id');
    }

    /** @return BelongsTo<User, $this> */
    public function requestDecider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'request_decided_by');
    }

    public function hasOpenRequest(): bool
    {
        return $this->request_status === self::REQUEST_OPEN;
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

    /**
     * JSON speichern (PROCESSES.md §7.5): Eine Änderung legt eine neue Version an, eine bestehende Version (freigegeben
     * oder Entwurf) bleibt unverändert. Der Schlüssel im JSON folgt dem der Definition. Ohne inhaltliche Änderung (auch
     * bei anderer Reihenfolge der Schlüssel) entsteht keine Version.
     *
     * @param  array<string, mixed>  $document
     */
    public function revise(array $document, ?int $userId): ?ProcessVersion
    {
        $document['key'] = $this->key;
        $latest = $this->latestVersion();

        if ($latest !== null && self::canonical($latest->document()) === self::canonical($document)) {
            return null;
        }

        return ProcessVersion::query()->create([
            'process_definition_id' => $this->id,
            'version' => ($latest === null ? 0 : $latest->version) + 1,
            'definition' => $document,
            'created_by' => $userId,
        ]);
    }

    /** Objekte nach Schlüssel sortiert, Listen in ihrer Reihenfolge (Vergleich unabhängig von der Datenbank). */
    private static function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $value = array_map(self::canonical(...), $value);

        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }

    /** Läuft eine Instanz (auch wartend oder angehalten)? Eine Definition läuft höchstens einmal gleichzeitig (§8.4). */
    public function hasOpenInstance(): bool
    {
        return $this->instances()->whereIn('status', ProcessInstance::OPEN)->exists();
    }

    /** Die offene Instanz, gleich wer sie gestartet hat. */
    public function openInstance(): ?ProcessInstance
    {
        // Eine abgelaufene wartende bzw. angehaltene Instanz sperrt nicht mehr (B-223), auch bevor sie abgebrochen ist.
        return $this->instances()->whereIn('status', ProcessInstance::OPEN)
            ->where(static fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->with('user')->latest('id')->first();
    }
}
