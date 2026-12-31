<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\Auth\RoleSimulation;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessValidator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Persönliche Regeln (B-142 P2.4, RULES.md §4.1, ARCHITECTURE Nr. 51, 82): eine Regel mit Eigentümerin,
 * angelegt bzw. geändert, Bedingung und genau „mich benachrichtigen“. Wie persönliche Läufe ohne Freigabe: Jede gültige
 * Fassung (ProcessValidator mit personal) wird sofort die geltende und setzt die Grundtabelle; eine ungültige bleibt
 * Entwurf. Anlegen braucht *Eigene Automatisierungen* der App, höchstens `commands.personal_rules_max` je Person und App.
 *
 * Sie ruht (dormant()), wenn das Konto inaktiv ist, das Recht fehlt oder die Eigentümerin die Tabelle nicht mehr sehen
 * darf; gelöscht wird sie erst mit dem endgültigen Löschen des Kontos (Nr. 116).
 */
final readonly class PersonalRules
{
    public const string INACTIVE = 'inactive';

    public const string RIGHT = 'right';

    public const string TABLE = 'table';

    public function __construct(
        private ProcessValidator $validator,
        private CustomTableLookup $lookup,
    ) {}

    public static function max(): int
    {
        return max(1, (int) config('commands.personal_rules_max', 20));
    }

    /**
     * Darf die Person in der App eine weitere anlegen?
     */
    public static function canCreate(User $user, int $appId): bool
    {
        return ProcessPermissions::canOwn($user, $appId) && ! app(RoleSimulation::class)->isActive()
            && ProcessDefinition::query()->rules()->where('app_id', $appId)->where('owner_id', $user->id)->count() < self::max();
    }

    /**
     * @param  array<string, string>  $name
     * @param  array<string, mixed>  $document
     *
     * @throws AuthorizationException ohne *Eigene Automatisierungen*
     * @throws BusinessRuleException mit Code rules.personal_max über der Höchstzahl
     */
    public function create(User $owner, int $appId, array $name, array $document, bool $active = true): ProcessDefinition
    {
        if (! ProcessPermissions::canOwn($owner, $appId) || app(RoleSimulation::class)->isActive()) {
            throw new AuthorizationException(__('processes.errors.own'));
        }

        if (! self::canCreate($owner, $appId)) {
            throw new BusinessRuleException(__('rules.personal.max', ['max' => self::max()]), 'rules.personal_max');
        }

        return DB::transaction(function () use ($owner, $appId, $name, $document, $active): ProcessDefinition {
            $definition = ProcessDefinition::query()->create([
                'app_id' => $appId,
                'key' => PersonalProcesses::freeKey('meldung_'.(reset($name) ?: 'regel')),
                'kind' => ProcessFormat::RULE,
                'name' => $name,
                'is_active' => $active,
                'owner_id' => $owner->id,
                'is_shared' => false,
            ]);
            $this->save($definition, $document, $owner);

            return $definition->refresh();
        });
    }

    /**
     * JSON speichern (neue Version bei Änderung) und, wenn gültig und die Tabelle sichtbar, zur geltenden machen.
     *
     * @param  array<string, mixed>  $document
     * @return bool gilt die neueste Version?
     */
    public function save(ProcessDefinition $definition, array $document, User $user): bool
    {
        $definition->revise($document, (int) $user->id);
        $latest = $definition->latestVersion();

        if ($latest === null) {
            return false;
        }

        $document = $latest->document();
        $validation = $this->validator->validate($document, (int) $definition->app_id, personal: true);
        $table = $this->lookup->byName((string) ($document['trigger']['table'] ?? ''));

        if (! $validation->ok() || ! $table instanceof CustomTable || ! DataAccess::allows($user, $table, 'view')) {
            return false;
        }

        $latest->update(['validation' => $validation->toArray()]);
        $definition->update(['current_version' => $latest->version, 'custom_table_id' => $table->id]);

        return true;
    }

    /**
     * Warum die Regel ruht (INACTIVE, RIGHT, TABLE), sonst null.
     */
    public static function dormant(ProcessDefinition $definition, ?User $owner = null, ?CustomTable $table = null): ?string
    {
        $owner ??= $definition->owner;

        if (! $owner instanceof User || ! $owner->is_active) {
            return self::INACTIVE;
        }

        if (! ProcessPermissions::canOwn($owner, $definition->app_id)) {
            return self::RIGHT;
        }

        $table ??= $definition->customTable;

        if ($table instanceof CustomTable) {
            // Rechte in der App der Regel, ohne die angemeldete Person zu verändern.
            $probe = clone $owner;
            $probe->current_app_id = $definition->app_id;

            if (! DataAccess::allows($probe, $table, 'view')) {
                return self::TABLE;
            }
        }

        return null;
    }
}
