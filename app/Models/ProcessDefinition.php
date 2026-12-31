<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\ProcessDefinition as BaseProcessDefinition;
use App\Models\Concerns\BelongsToApp;
use App\Models\Concerns\HasAuditLog;
use App\Models\Concerns\HasStableKey;
use App\Models\Concerns\HasTranslatedAttributes;
use App\Processes\ProcessFormat;
use App\Processes\ProcessGroupKeys;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessSchedule;
use App\Processes\ProcessTriggers;
use App\Processes\Rules\RuleFormat;
use App\Processes\Rules\RuleRegistry;
use App\Processes\StartableDefinitions;
use App\Processes\TableDefinitions;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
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
        // Gruppe (B-273 W3, Nr. 107) nur aus der eigenen App: Wechselt die App oder ist die Definition persönlich, fällt
        // sie weg (Zustand, kein Fehler).
        static::saving(static function (self $definition): void {
            if ($definition->process_group_id === null) {
                return;
            }

            if ($definition->owner_id !== null || ! ProcessGroup::query()->whereKey($definition->process_group_id)->where('app_id', $definition->app_id)->exists()) {
                $definition->process_group_id = null;
            }
        });
        static::saved(static function (self $definition): void {
            ProcessPermissions::sync($definition);
            app(TableDefinitions::class)->flush();
            app(RuleRegistry::class)->flush();
            app(ProcessTriggers::class)->flush();
            app(StartableDefinitions::class)->flush();
        });
        static::deleted(static function (self $definition): void {
            ProcessPermissions::remove($definition);
            app(TableDefinitions::class)->flush();
            app(RuleRegistry::class)->flush();
            app(ProcessTriggers::class)->flush();
            app(StartableDefinitions::class)->flush();
            // Zeitplan (Aufgaben „Prozess starten“) geht mit dem Lauf (B-142 P1b.1).
            app(ProcessSchedule::class)->delete($definition);
        });
    }

    /** Adressen der Oberfläche über die UUID (Resource mit recordRouteKeyName uuid), nicht über die fortlaufende ID. */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /** Name in der Sprache der Anwendung (Rückfallkette), wie App::displayName(). */
    public function displayName(): string
    {
        return (string) $this->getTranslation('name', app()->getLocale());
    }

    /** Regel (B-142 P2.1): läuft beim Speichern, hat weder Recht je Definition noch Instanzen. */
    public function isRule(): bool
    {
        return $this->kind === ProcessFormat::RULE;
    }

    /**
     * Nur Läufe (Liste „Läufe“, Zeitplan, Rechte je Definition); Regeln haben ihre eigene Liste.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeRuns(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('kind'), ProcessFormat::RUN);
    }

    /** Prozess (B-142 P3.1): Ablauf mit Wartepunkten; mehrere offene Instanzen, kein Verfall. */
    public function isProcess(): bool
    {
        return $this->kind === ProcessFormat::PROCESS;
    }

    /**
     * Nur Prozesse (Liste „Prozesse“).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    /** Prozess, der für einen Datensatz läuft (`trigger.on: record`, B-142 P3.2): Start beim Speichern oder aus einer Regel. */
    public function startsForRecord(): bool
    {
        return $this->isProcess() && ProcessTriggers::table($this->currentVersion()?->document() ?? []) !== null;
    }

    /**
     * Ziel von `process.start` und `call` (B-142 P3.2, P3.4a): ein für alle gespeicherter Prozess, gefunden über seinen
     * Schlüssel. Heute nur in der App der aufrufenden Definition; die eine Stelle, an der ein späteres Ziel in einer
     * anderen App dazukommt (WORKFLOWS.md §9 Leitplanke 11). Ohne App (Anzeige) gilt der Schlüssel allein.
     */
    public static function startTarget(?int $appId, mixed $key): ?self
    {
        if (! is_string($key) || $key === '') {
            return null;
        }

        return self::query()->processes()->whereNull('owner_id')->where('key', $key)
            ->when($appId !== null, static fn (Builder $query): Builder => $query->where('app_id', $appId))->first();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeProcesses(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('kind'), ProcessFormat::PROCESS);
    }

    /**
     * Nur Regeln.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeRules(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('kind'), ProcessFormat::RULE);
    }

    /** Grundtabelle einer Regel (aus der freigegebenen Version). @return BelongsTo<CustomTable, $this> */
    public function customTable(): BelongsTo
    {
        return $this->belongsTo(CustomTable::class);
    }

    /** @return HasMany<RuleRun, $this> */
    public function ruleRuns(): HasMany
    {
        return $this->hasMany(RuleRun::class);
    }

    /**
     * Knopf (B-142 P2.4, Nr. 82): Regel für alle mit dem Ereignis `manual` in der geltenden oder neuesten Fassung; sie
     * hat ein Recht je Definition wie ein Lauf („Regel ausführen: Name“).
     */
    public function isButton(): bool
    {
        if (! $this->isRule() || $this->isPersonal()) {
            return false;
        }

        foreach ([$this->currentVersion(), $this->latestVersion()] as $version) {
            if ($version !== null && in_array(RuleFormat::MANUAL, (array) ($version->document()['trigger']['events'] ?? []), true)) {
                return true;
            }
        }

        return false;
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

    /** Name der Eigentümerin für die Anzeige, auch wenn ihr Konto im Papierkorb liegt („Name (gelöscht)“, Nr. 116). */
    public function ownerName(): string
    {
        if ($this->owner_id === null || $this->owner !== null) {
            return $this->owner->name ?? '–';
        }

        $name = User::onlyTrashed()->whereKey($this->owner_id)->value('name');

        return $name === null ? '–' : (string) __('activity.deleted_user', ['name' => $name]);
    }

    /**
     * Wann dieser persönliche Lauf aus einer einmaligen Ausführung gespeichert wurde, wenn es sie nicht mehr gibt
     * (B-275/E2): aus dem Änderungsprotokoll, solange der Eintrag besteht.
     */
    public function savedFromGoneInstanceAt(): ?CarbonInterface
    {
        if ($this->source_instance_id !== null || ! $this->isPersonal()) {
            return null;
        }

        return once(fn (): ?CarbonInterface => Activity::query()->whereMorphedTo('subject', $this)->where('event', 'saved_from')->oldest('id')->first()?->created_at);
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

    /**
     * Startrecht der Gruppe (B-273 W4, Nr. 108), wenn die Definition einer angehört; über `ProcessGroupKeys`, damit Listen
     * keine Abfrage je Definition brauchen.
     */
    public function groupPermission(): ?string
    {
        $key = $this->process_group_id === null ? null : app(ProcessGroupKeys::class)->of((int) $this->process_group_id);

        return $key === null ? null : ProcessGroup::START_PERMISSION_PREFIX.$key;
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

    /** Inaktiv, weil die Freigabe nicht mehr gilt (B-225, Nr. 83); der Grund steht in `approval_problem`. */
    public function approvalInvalid(): bool
    {
        return ! $this->is_active && $this->approval_problem !== null;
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
