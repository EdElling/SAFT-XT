<?php

declare(strict_types=1);

namespace App\Processes;

use App\Apps\AppPermissions;
use App\Documents\DocumentGenerator;
use App\Documents\Templates\TemplateFields;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\Exceptions\BusinessRuleException;
use App\Models\ProcessDefinition;
use App\Models\ProcessVersion;
use App\Models\User;
use App\Support\AppLocale;
use App\Support\Bell;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\App;

/**
 * Freigabe einer Version mit deklarierter Wirkung (ARCHITECTURE Nr. 49, PROCESSES.md §5.4, Frage 17): Wer freigibt,
 * verwaltet die Läufe der App und hat jedes Recht der Deklaration selbst (Lesen, Anlegen, Ändern, Löschen je Tabelle;
 * für document.generate *Dokumente: erzeugen* und Leserecht auf jeder Tabelle, die eine Vorlage erreichen kann).
 * Die Freigabe wird bei **jedem Start** geprüft; ist sie ungültig (Person fehlt, inaktiv, Recht verloren, Definition
 * nicht mehr gültig), wird die Definition inaktiv und wer die Läufe der App verwaltet, bekommt eine Mitteilung. Die
 * sofortige Prüfung bei Änderungen an Rollen und Konten kommt mit P2.
 */
final class ProcessApproval
{
    /** Recht der Person je Befehl der Deklaration (DataPermissions::ACTIONS). */
    private const array ACTIONS = [
        ProcessFormat::READ => 'view',
        'record.create' => 'create',
        'record.update' => 'update',
        'record.delete' => 'delete',
        'record.restore' => 'delete',
    ];

    public function __construct(private readonly ProcessValidator $validator, private readonly CustomTableLookup $lookup) {}

    /**
     * @throws AuthorizationException ohne *Prozesse: verwalten*
     * @throws BusinessRuleException ungültige Definition (processes.invalid_definition) oder fehlende Rechte
     *                               (processes.approver_rights)
     */
    public function approve(ProcessVersion $version, User $approver): void
    {
        $definition = $version->process_definition;

        if (! ProcessPermissions::canManage($approver, $definition->app_id)) {
            throw new AuthorizationException(__('processes.errors.manage'));
        }

        $validation = $this->validator->validate($version->document(), $definition->app_id);

        if (! $validation->ok()) {
            throw new BusinessRuleException(__('processes.errors.invalid_definition', ['message' => $validation->errors[0]['path'].': '.$validation->errors[0]['message']]), 'processes.invalid_definition');
        }

        $effect = DeclaredEffect::fromArray((array) ($version->document()['effect'] ?? []));
        $missing = $this->missingRights($approver, $effect, $definition->app_id);

        if ($missing !== []) {
            throw new BusinessRuleException(__('processes.errors.approver_rights', ['rights' => implode(', ', $missing)]), 'processes.approver_rights');
        }

        $version->update(['validation' => $validation->toArray(), 'effect' => $effect->toArray(), 'approved_by' => $approver->id, 'approved_at' => now()]);
        // Regel (B-142 P2.1): Grundtabelle der freigegebenen Version, damit der Writer ihre Regeln je Tabelle findet.
        $table = $definition->isRule() ? $this->lookup->byName((string) ($version->document()['trigger']['table'] ?? '')) : null;
        $definition->update(['current_version' => $version->version, 'is_active' => true, ...($definition->isRule() ? ['custom_table_id' => $table?->id] : [])]);
    }

    /** Grund, warum die Freigabe der Version nicht (mehr) gilt, als Code; null = gültig. */
    public function problem(ProcessVersion $version): ?string
    {
        if (! $version->isApproved()) {
            return 'not_approved';
        }

        $approver = $version->approved_by === null ? null : User::query()->find($version->approved_by);

        if ($approver === null || ! $approver->is_active) {
            return 'approver_inactive';
        }

        $definition = $version->process_definition;
        $effect = $version->approvedEffect();

        if (! $effect->equals(DeclaredEffect::fromArray((array) ($version->document()['effect'] ?? [])))) {
            return 'effect_changed';
        }

        if (! ProcessPermissions::canManage($approver, $definition->app_id) || $this->missingRights($approver, $effect, $definition->app_id) !== []) {
            return 'approver_rights';
        }

        return $this->validator->validate($version->document(), $definition->app_id)->ok() ? null : 'invalid_definition';
    }

    /** Definition inaktiv setzen und wer die Läufe der App verwaltet, benachrichtigen. */
    public function invalidate(ProcessDefinition $definition, string $problem): void
    {
        $definition->update(['is_active' => false]);

        foreach (User::query()->where('is_active', true)->get() as $user) {
            if (! ProcessPermissions::canManage($user, $definition->app_id)) {
                continue;
            }

            $previous = App::getLocale();

            try {
                App::setLocale(AppLocale::forUser($user));
                Bell::send($user, Notification::make()
                    ->title(__($definition->isRule() ? 'rules.notifications.invalidated' : 'processes.notifications.invalidated', ['name' => $definition->displayName()]))
                    ->body(__('processes.approval.'.$problem))
                    ->warning());
            } finally {
                App::setLocale($previous);
            }
        }
    }

    /**
     * Rechte der Deklaration, die der Person fehlen, als „Befehl: Tabelle“.
     *
     * @return list<string>
     */
    public function missingRights(User $user, DeclaredEffect $effect, int $appId): array
    {
        $missing = [];

        foreach ($effect->toArray() as $entry) {
            if ($entry['command'] === ProcessFormat::DOCUMENT) {
                $missing = [...$missing, ...$this->missingForDocuments($user, (string) $entry['table'], $appId)];

                continue;
            }

            $action = self::ACTIONS[$entry['command']] ?? null;
            $table = $entry['table'] === null ? null : $this->lookup->byName($entry['table']);
            $allowed = $action === null
                ? AppPermissions::can($user, ProcessPermissions::MANAGE, $appId)
                : $table !== null && $table->app_id === $appId && DataAccess::allows($user, $table, $action);

            if (! $allowed) {
                $missing[] = $entry['command'].($entry['table'] === null ? '' : ': '.$entry['table']);
            }
        }

        return array_values(array_unique($missing));
    }

    /**
     * Belege (B-142 P1b.2): Recht *Dokumente: erzeugen* der App und Leserecht auf der Grundtabelle und allem, was eine
     * Vorlage von ihr aus erreicht (gerendert wird ohne Zeilenrechte, RecordContext $system).
     *
     * @return list<string>
     */
    private function missingForDocuments(User $user, string $tableName, int $appId): array
    {
        $table = $this->lookup->byName($tableName);

        if ($table === null || $table->app_id !== $appId || ! AppPermissions::can($user, DocumentGenerator::PERMISSION, $appId)) {
            return [ProcessFormat::DOCUMENT.': '.$tableName];
        }

        $missing = [];

        foreach (TemplateFields::reachable($table) as $name => $reached) {
            if (! DataAccess::allows($user, $reached, 'view')) {
                $missing[] = ProcessFormat::READ.': '.$name;
            }
        }

        return $missing;
    }
}
