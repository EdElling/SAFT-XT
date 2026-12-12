<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\ProcessDefinition;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Sofortige Prüfung der Freigabe (B-225, ARCHITECTURE Nr. 83, PROCESSES.md Frage 17): Änderungen an Rollen, Rechten,
 * Konten, Apps und am Datenmodell melden hier, wen bzw. was sie betreffen. Nach der Antwort (defer, auch bei einem
 * Fehler) prüft flush() die betroffenen Läufe und Regeln für alle – aktiv, mit freigegebener Version, ohne
 * Eigentümerin – je Definition einmal; ist die Freigabe ungültig, macht ProcessApproval::invalidate() sie inaktiv und
 * hält ihre offenen Instanzen fest. Persönliche Definitionen haben keine Freigabe (Nr. 51) und bleiben unberührt.
 *
 * Gebunden als scoped: ein Sammler je Request bzw. Arbeit. Bricht die Prüfung ab, fangen Start, RuleEngine und
 * ProcessRunner den Fall trotzdem.
 */
final class ApprovalWatch
{
    /** @var array<int, true> Personen, deren Freigaben zu prüfen sind */
    private array $users = [];

    /** @var array<int, true> Apps, deren Läufe und Regeln alle zu prüfen sind */
    private array $apps = [];

    private bool $scheduled = false;

    /** @param  iterable<int|string>  $ids */
    public function users(iterable $ids): void
    {
        foreach ($ids as $id) {
            $this->users[(int) $id] = true;
        }

        $this->schedule();
    }

    /** Rechte der Rolle geändert, Rolle entzogen oder gelöscht: ihre Mitglieder, jetzt gelesen (vor dem Löschen). */
    public function role(Role $role): void
    {
        $this->users($role->users()->pluck('users.id')->all());
    }

    /** App (de)aktiviert oder ihr Datenmodell geändert. */
    public function app(?int $appId): void
    {
        if ($appId === null) {
            return;
        }

        $this->apps[$appId] = true;
        $this->schedule();
    }

    public function pending(): bool
    {
        return $this->users !== [] || $this->apps !== [];
    }

    /**
     * Gesammeltes prüfen.
     *
     * @return list<int> IDs der Definitionen, die dabei inaktiv wurden
     */
    public function flush(): array
    {
        [$users, $apps] = [array_keys($this->users), array_keys($this->apps)];
        $this->users = [];
        $this->apps = [];
        $this->scheduled = false;

        if ($users === [] && $apps === []) {
            return [];
        }

        $approval = app(ProcessApproval::class);
        $invalidated = [];

        foreach ($this->affected($users, $apps) as $definition) {
            $version = $definition->currentVersion();

            if ($version === null || ($problem = $approval->problem($version)) === null) {
                continue;
            }

            if ($approval->invalidate($definition, $problem)) {
                $invalidated[] = $definition->id;
            }
        }

        return $invalidated;
    }

    /**
     * Aktive Definitionen für alle, deren aktuelle Version eine der Personen freigegeben hat oder die zu einer der Apps
     * gehören.
     *
     * @param  list<int>  $users
     * @param  list<int>  $apps
     * @return iterable<ProcessDefinition>
     */
    private function affected(array $users, array $apps): iterable
    {
        return ProcessDefinition::query()
            ->where('is_active', true)
            ->whereNull('owner_id')
            ->whereNotNull('current_version')
            ->where(static function (Builder $query) use ($users, $apps): void {
                $query->whereIn('app_id', $apps)
                    ->orWhereHas('versions', static fn (Builder $versions): Builder => $versions
                        ->whereColumn((new ProcessVersion)->qualifyColumn('version'), (new ProcessDefinition)->qualifyColumn('current_version'))
                        ->whereIn('approved_by', $users));
            })
            ->lazyById();
    }

    private function schedule(): void
    {
        if ($this->scheduled) {
            return;
        }

        $this->scheduled = true;

        defer(function (): void {
            try {
                $this->flush();
            } catch (Throwable $e) {
                report($e);
            }
        }, 'approval-watch', always: true);
    }

    /** Konto deaktiviert bzw. gelöscht (User::booted()). */
    public function user(User $user): void
    {
        $this->users([$user->id]);
    }
}
