<?php

declare(strict_types=1);

namespace App\Apps;

use App\DynamicData\Write\WriteContext;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\WorkItem;
use App\Work\Types\AppRestoreWork;
use App\Work\Types\SnapshotRefreshWork;
use App\Work\WorkRegistry;
use App\Work\WritesRecords;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sperre einer App (B-141, BACKUP_RESTORE.md §4.2, ARCHITECTURE Nr. 33, 34): während einer App-Sicherung nur lesbar,
 * während einer Wiederherstellung ganz gesperrt (auch Lesen, DataAccess über App::isRestoringId()).
 *
 * - Gesperrt wird erst, wenn keine schreibende Arbeit der App offen ist; danach starten keine neuen.
 * - Der RecordWriter liest die Sperre in der Vorher-Phase mit sharedLock() auf der App-Zeile, einmal je Transaktion.
 *   acquire() ändert dieselbe Zeile und wartet so, bis laufende Schreibvorgänge committet sind.
 * - Die Sperre trägt ein Kennzeichen (im Zustand der sperrenden Arbeit) und gilt bis locked_until; jeder Schritt
 *   verlängert sie mit renew(). Bleibt die Arbeit liegen, hebt sie sich nach LEASE_MINUTES selbst auf.
 * - Scheitert auch die Rücknahme einer Wiederherstellung, bleibt die App mit „restore_failed“ ohne Ablauf gesperrt
 *   (hold()); nur eine neue Wiederherstellung mit recover (app:restore) übernimmt diese Sperre.
 *
 * Geschrieben wird mit dem Query Builder: Die Sperre ist Laufzeit, keine Änderung an der App (kein Protokoll, kein
 * updated_at).
 */
final readonly class AppLock
{
    public const string BACKUP = 'backup';

    public const string RESTORE = 'restore';

    public const string RESTORE_FAILED = 'restore_failed';

    /** Arten, während der niemand die Daten der App liest. */
    public const array BLOCKS_READING = [self::RESTORE, self::RESTORE_FAILED];

    public const string ERROR_CODE = 'apps.locked';

    /** So lange gilt eine Sperre ohne Verlängerung. */
    public const int LEASE_MINUTES = 10;

    /** „restore_failed“ läuft praktisch nicht ab (TIMESTAMP von MySQL reicht nur bis 2038). */
    private const int HOLD_YEARS = 5;

    /**
     * Arten, die nicht als schreibende Arbeit der App zählen: Datenstände ds_* angebundener Tabellen und die
     * Wiederherstellung, die die App selbst sperrt (sie wartet in ihrer Phase „lock“ auf die übrigen).
     */
    private const array NOT_APP_DATA = [SnapshotRefreshWork::KEY, AppRestoreWork::KEY];

    public function __construct(private WorkRegistry $registry) {}

    /**
     * Sperren; liefert das Kennzeichen für renew() und release().
     *
     * @param  bool  $recover  eine Sperre „restore_failed“ übernehmen (Wiederherstellung nach gescheiterter Rücknahme)
     *
     * @throws BusinessRuleException wenn die App schon gesperrt ist oder eine schreibende Arbeit der App läuft
     */
    public function acquire(App $app, string $kind, bool $recover = false): string
    {
        if (($work = $this->openWritingWork($app->id)) !== null) {
            throw new BusinessRuleException(__('apps.lock.work_running', ['work' => $work->type()->label()]), self::ERROR_CODE);
        }

        $token = (string) Str::uuid();
        $now = Carbon::now();
        $updated = DB::table('apps')->where('id', $app->id)
            ->where(static fn ($query) => $query->whereNull('locked_until')->orWhere('locked_until', '<', $now)
                ->when($recover, static fn ($query) => $query->orWhere('locked_kind', self::RESTORE_FAILED)))
            ->update(['locked_kind' => $kind, 'lock_token' => $token, 'locked_at' => $now, 'locked_until' => $now->copy()->addMinutes(self::LEASE_MINUTES)]);
        App::forgetStates();

        if ($updated !== 1) {
            throw new BusinessRuleException(__('apps.lock.already', ['name' => $app->displayName()]), self::ERROR_CODE);
        }

        return $token;
    }

    /** Gescheiterte Rücknahme: die App bleibt ohne Ablauf gesperrt, bis eine Wiederherstellung mit recover gelingt. */
    public function hold(int $appId, string $token): void
    {
        DB::table('apps')->where('id', $appId)->where('lock_token', $token)
            ->update(['locked_kind' => self::RESTORE_FAILED, 'locked_until' => Carbon::now()->addYears(self::HOLD_YEARS)]);
        App::forgetStates();
    }

    /** Verlängern; false, wenn die Sperre inzwischen abgelaufen oder von einer anderen Arbeit genommen ist. */
    public function renew(int $appId, string $token): bool
    {
        $now = Carbon::now();
        $mine = static fn () => DB::table('apps')->where('id', $appId)->where('lock_token', $token)->where('locked_until', '>=', $now);

        // Nicht über die Zahl der geänderten Zeilen: MySQL zählt eine Zeile, deren Wert gleich bleibt, nicht mit.
        $mine()->update(['locked_until' => $now->copy()->addMinutes(self::LEASE_MINUTES)]);

        return $mine()->exists();
    }

    public function release(int $appId, string $token): void
    {
        DB::table('apps')->where('id', $appId)->where('lock_token', $token)
            ->update(['locked_kind' => null, 'lock_token' => null, 'locked_at' => null, 'locked_until' => null]);
        App::forgetStates();
    }

    /**
     * Gültige Sperre der App oder null.
     *
     * @return array{kind: string, at: Carbon}|null
     */
    public function state(?int $appId): ?array
    {
        if ($appId === null) {
            return null;
        }

        $row = DB::table('apps')->where('id', $appId)->first(['locked_kind', 'locked_at', 'locked_until']);

        return $row === null ? null : self::valid($row);
    }

    /**
     * Für den Schreibweg: Datensätze einer gesperrten App werden nicht geschrieben. Je Transaktion und App einmal
     * gelesen, mit geteilter Sperre auf der App-Zeile bis zum Commit.
     *
     * @throws BusinessRuleException
     */
    public function assertRecordWritable(DynamicRecord $record): void
    {
        $appId = $record->customTable()?->app_id;

        if ($appId === null) {
            return;
        }

        WriteContext::once('app-lock:'.$appId, function () use ($appId): void {
            $row = DB::table('apps')->where('id', $appId)->sharedLock()->first(['name', 'locked_kind', 'locked_at', 'locked_until']);

            if ($row !== null && self::valid($row) !== null) {
                throw self::locked($row->locked_kind, self::name($row->name));
            }
        });
    }

    /**
     * Für Strukturänderungen und neue schreibende Arbeiten.
     *
     * @throws BusinessRuleException
     */
    public function assertUnlocked(?int $appId): void
    {
        if (($state = $this->state($appId)) !== null) {
            throw self::locked($state['kind'], (string) App::query()->find($appId)?->displayName());
        }
    }

    public function assertTableUnlocked(CustomTable $table): void
    {
        $this->assertUnlocked($table->app_id === null ? null : (int) $table->app_id);
    }

    /** Schreibt diese Art von Arbeit in die Tabellen einer App? */
    public function writesAppData(string $type): bool
    {
        return ! in_array($type, self::NOT_APP_DATA, true)
            && $this->registry->has($type) && $this->registry->get($type) instanceof WritesRecords;
    }

    /** Offene Arbeit der App, die in ihre Tabellen schreibt (Import, Sammeländerung, Dokumente …). */
    public function openWritingWork(int $appId): ?WorkItem
    {
        return WorkItem::query()->where('app_id', $appId)->whereIn('status', WorkItem::OPEN)->get()
            ->first(fn (WorkItem $item): bool => $this->writesAppData($item->type));
    }

    private static function locked(string $kind, string $name): BusinessRuleException
    {
        return new BusinessRuleException(__('apps.lock.'.$kind, ['name' => $name]), self::ERROR_CODE, __('apps.lock.title'));
    }

    /** @return array{kind: string, at: Carbon}|null */
    private static function valid(object $row): ?array
    {
        if ($row->locked_kind === null || $row->locked_until === null || Carbon::parse($row->locked_until)->isPast()) {
            return null;
        }

        return ['kind' => (string) $row->locked_kind, 'at' => Carbon::parse($row->locked_at)];
    }

    /** Name aus der JSON-Spalte in der Sprache der Anwendung. */
    private static function name(mixed $json): string
    {
        $names = is_string($json) ? (array) json_decode($json, true) : (array) $json;

        return (string) ($names[app()->getLocale()] ?? $names[config('app.fallback_locale')] ?? reset($names) ?: '');
    }
}
