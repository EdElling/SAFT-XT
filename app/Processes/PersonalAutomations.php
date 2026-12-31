<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Persönliche Regeln und Läufe eines Kontos (B-308, ARCHITECTURE Nr. 116): Im Papierkorb und bei inaktivem Konto ruhen
 * sie, nach dem Wiederherstellen gelten sie wieder; erst das endgültige Löschen entfernt sie (User::booted()).
 */
final readonly class PersonalAutomations
{
    public const string OWNER_INACTIVE = 'owner_inactive';

    public const string OWNER_RIGHT = 'owner_right';

    public function __construct(private ProcessService $processes) {}

    /** Warum eine Instanz eines persönlichen Laufs jetzt nicht als ihre Eigentümerin weiterlaufen darf; null, wenn nichts. */
    public static function problem(ProcessInstance $instance): ?string
    {
        $definition = $instance->process_definition;

        if ($definition === null || ! $definition->isPersonal()) {
            return null;
        }

        // Frisch gelesen: Zwischen zwei Stücken kann das Konto gelöscht oder deaktiviert worden sein.
        $owner = User::query()->find($definition->owner_id);

        return match (true) {
            $owner === null || ! $owner->is_active => self::OWNER_INACTIVE,
            ! ProcessPermissions::canOwn($owner, $definition->app_id) => self::OWNER_RIGHT,
            default => null,
        };
    }

    /**
     * Anzahl ohne Inhalte, für die Dialoge der Benutzerverwaltung.
     *
     * @param  list<int>  $userIds
     * @return array{rules: int, runs: int, open: int, requests: int}
     */
    public function count(array $userIds): array
    {
        $owned = static fn (): Builder => ProcessDefinition::query()->whereIn('owner_id', $userIds);

        return [
            'rules' => $owned()->rules()->count(),
            'runs' => $owned()->runs()->count(),
            'open' => ProcessInstance::query()->whereIn('process_definition_id', $owned()->select('id'))->whereIn('status', ProcessInstance::OPEN)->count(),
            'requests' => $owned()->where('request_status', ProcessDefinition::REQUEST_OPEN)->count(),
        ];
    }

    /**
     * Beim endgültigen Löschen: offene Instanzen abbrechen, dann Definitionen samt Versionen und Zeitplan löschen.
     * Instanzen, ihre Schritte und das Änderungsprotokoll bleiben, ebenso Kopien für alle aus einem Antrag.
     */
    public function remove(User $owner): void
    {
        foreach (ProcessDefinition::query()->where('owner_id', $owner->id)->orderBy('id')->get() as $definition) {
            foreach ($definition->instances()->whereIn('status', ProcessInstance::OPEN)->get() as $instance) {
                $this->processes->abandon($instance, (string) __('processes.messages.owner_deleted'));
            }

            $definition->delete();
        }
    }
}
