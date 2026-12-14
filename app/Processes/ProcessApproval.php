<?php

declare(strict_types=1);

namespace App\Processes;

use App\Apps\AppPermissions;
use App\Commands\Messages\Mail;
use App\Documents\DocumentGenerator;
use App\Documents\DocumentMailer;
use App\Documents\Templates\TemplateFields;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\Exceptions\BusinessRuleException;
use App\Models\Menu;
use App\Models\ProcessDefinition;
use App\Models\ProcessVersion;
use App\Models\Report;
use App\Models\RuleRun;
use App\Models\User;
use App\Reports\ReportRunner;
use App\Work\DescribesParameters;
use App\Work\WorkRegistry;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Freigabe einer Version mit deklarierter Wirkung (ARCHITECTURE Nr. 49, PROCESSES.md §5.4, Frage 17): Wer freigibt,
 * verwaltet die Läufe der App und hat jedes Recht der Deklaration selbst (Lesen, Anlegen, Ändern, Löschen je Tabelle;
 * für document.generate *Dokumente: erzeugen* und Leserecht auf jeder Tabelle, die eine Vorlage erreichen kann).
 * Die Freigabe wird gleich nach einer Änderung an Rollen, Rechten, Konten, Apps oder am Datenmodell geprüft
 * (ApprovalWatch, B-225 Nr. 83), dazu bei jedem Start, beim Ausführen einer Regel und vor jedem Stück einer Instanz. Ist
 * sie ungültig (Person fehlt, inaktiv, Recht verloren, Definition nicht mehr gültig), wird die Definition inaktiv, ihre
 * offenen Instanzen werden festgehalten (ApprovalHold), und wer die Läufe der App verwaltet, bekommt eine Mitteilung.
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
        ProcessFormat::FILE_ATTACH => 'update',
        ProcessFormat::FILE_DETACH => 'update',
    ];

    public function __construct(
        private readonly ProcessValidator $validator,
        private readonly CustomTableLookup $lookup,
        private readonly ApprovalHold $hold,
    ) {}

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
        $missing = $this->missingRights($approver, $effect, $definition->app_id, $version->document());

        if ($missing !== []) {
            throw new BusinessRuleException(__('processes.errors.approver_rights', ['rights' => implode(', ', $missing)]), 'processes.approver_rights');
        }

        $version->update(['validation' => $validation->toArray(), 'effect' => $effect->toArray(), 'approved_by' => $approver->id, 'approved_at' => now()]);
        // Regel (B-142 P2.1): Grundtabelle der freigegebenen Version, damit der Writer ihre Regeln je Tabelle findet.
        // Ebenso ein Prozess mit Datensatz (B-142 P3.2): Der Writer findet die Prozesse, die sich beim Speichern starten.
        $onTable = $definition->isRule() || $definition->isProcess();
        $name = $definition->isRule() ? (string) ($version->document()['trigger']['table'] ?? '') : (string) ProcessTriggers::table($version->document());
        $table = $onTable && $name !== '' ? $this->lookup->byName($name) : null;
        $definition->update(['current_version' => $version->version, 'is_active' => true, 'approval_problem' => null, ...($onTable ? ['custom_table_id' => $table?->id] : [])]);
        // Festgehaltene Instanzen (B-225): dieselbe Version wieder frei, eine andere abgebrochen.
        $this->hold->release($definition, $version);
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

        if (! ProcessPermissions::canManage($approver, $definition->app_id) || $this->missingRights($approver, $effect, $definition->app_id, $version->document()) !== []) {
            return 'approver_rights';
        }

        return $this->validator->validate($version->document(), $definition->app_id)->ok() ? null : 'invalid_definition';
    }

    /**
     * Definition inaktiv setzen, den Grund vermerken, offene Instanzen festhalten (B-225, Nr. 83), ins Protokoll schreiben
     * und wer die Läufe der App verwaltet, benachrichtigen. Nur beim Wechsel von aktiv auf inaktiv: Eine spätere Prüfung
     * (Start, RuleEngine, ProcessRunner, ApprovalWatch) meldet dieselbe ungültige Freigabe nicht noch einmal.
     *
     * @return bool ob die Definition eben abgeschaltet wurde
     */
    public function invalidate(ProcessDefinition $definition, string $problem): bool
    {
        $changed = DB::transaction(static function () use ($definition, $problem): bool {
            $locked = ProcessDefinition::query()->whereKey($definition->id)->lockForUpdate()->first();

            if ($locked === null || ! $locked->is_active) {
                return false;
            }

            $locked->update(['is_active' => false, 'approval_problem' => $problem]);

            return true;
        });

        $definition->refresh();

        if (! $changed) {
            return false;
        }

        $held = $definition->isRule() ? 0 : $this->hold->holdOpen($definition, $problem);

        if ($definition->isRule()) {
            $this->logRule($definition, $problem);
        }

        ProcessNotices::invalidated($definition, $problem, $held);

        return true;
    }

    /** Zeile im Regelprotokoll (`rule_runs`), sichtbar unter „Letzte Ausführungen“. */
    private function logRule(ProcessDefinition $definition, string $problem): void
    {
        $user = auth()->user();

        RuleRun::query()->insert([
            'app_id' => $definition->app_id,
            'process_definition_id' => $definition->id,
            'version' => (int) $definition->current_version,
            'table' => (string) ($definition->customTable->name ?? ''),
            'record_key' => null,
            'trigger' => RuleRun::APPROVAL,
            'outcome' => RuleRun::INVALIDATED,
            'message' => 'processes.approval.'.$problem,
            'chain_id' => null,
            'depth' => 0,
            'duration_ms' => 0,
            'user_id' => $user instanceof User ? $user->id : null,
            'created_at' => now(),
        ]);
    }

    /**
     * Rechte der Deklaration, die der Person fehlen, als „Befehl: Tabelle“.
     *
     * @return list<string>
     */
    /**
     * Rechte, die der Person für die deklarierte Wirkung fehlen. Mit der Definition prüft *Arbeit starten* auch die festen
     * Parameter der Blöcke (DescribesParameters::authorizeStart(), B-142 P4.3).
     *
     * @param  array<string, mixed>  $document
     * @return list<string>
     */
    public function missingRights(User $user, DeclaredEffect $effect, int $appId, array $document = []): array
    {
        $missing = [];

        foreach ($effect->toArray() as $entry) {
            // Export und Import (B-142 P4.3, Nr. 93): Freigabe in den Stammdaten und die Rechte wie beim Export bzw.
            // Import von Hand; der Export läuft mit deklarierter Wirkung ohne Zeilenrechte.
            if (in_array($entry['command'], [ProcessFormat::EXPORT_START, ProcessFormat::IMPORT_START], true)) {
                $table = $entry['table'] === null ? null : $this->lookup->byName($entry['table']);
                $actions = $entry['command'] === ProcessFormat::EXPORT_START ? ['view', 'export'] : ['view', 'create', 'import'];
                $enabled = $table !== null && ($entry['command'] === ProcessFormat::EXPORT_START
                    ? $table->export_enabled
                    : $table->import_enabled && ! $table->isExternal());
                $allowed = $enabled && $table->app_id === $appId
                    && array_filter($actions, static fn (string $action): bool => ! DataAccess::allows($user, $table, $action)) === [];

                if (! $allowed) {
                    $missing[] = $entry['command'].': '.$entry['table'];
                }

                continue;
            }

            // Arbeiten (B-142 P4.3): die Art entscheidet selbst, mit den festen Parametern der Blöcke.
            if ($entry['command'] === ProcessFormat::WORK_START) {
                if (! $this->mayStartWork($user, (string) $entry['table'], $appId, $document)) {
                    $missing[] = $entry['command'].': '.$entry['table'];
                }

                continue;
            }

            if ($entry['command'] === ProcessFormat::DOCUMENT) {
                $missing = [...$missing, ...$this->missingForDocuments($user, (string) $entry['table'], $appId)];

                continue;
            }

            // Auswertungen (B-142 P4.2, Nr. 92): eine geteilte Auswertung der App, die die Person ausführen darf; sie läuft
            // dann ohne Zeilenrechte.
            if ($entry['command'] === ProcessFormat::REPORT_RUN) {
                $report = Report::query()->keyed($entry['table'])->where('app_id', $appId)->first();

                if ($report === null || ! $report->is_shared || ! app(ReportRunner::class)->canRun($report, $user)) {
                    $missing[] = $entry['command'].': '.($report->name ?? (string) $entry['table']);
                }

                continue;
            }

            // Strukturbefehle (B-142 P4.4, Nr. 94): die Rechte wie von Hand in der App; eine Auswertung anlegen zusätzlich mit
            // Leserecht auf ihre Grundtabelle, ändern und löschen eine Auswertung bzw. einen Eintrag der App.
            if (in_array($entry['command'], ProcessFormat::STRUCTURE_COMMANDS, true)) {
                if (! $this->mayChangeStructure($user, $entry['command'], $entry['table'], $appId)) {
                    $missing[] = $entry['command'].($entry['table'] === null ? '' : ': '.$this->structureName($entry['command'], $entry['table']));
                }

                continue;
            }

            // E-Mails (B-142 P4.1, Nr. 91): *E-Mails: versenden* bzw. für Dokumente *Dokumente: versenden* der App.
            if (in_array($entry['command'], [ProcessFormat::MAIL, ProcessFormat::DOCUMENT_SEND], true)) {
                $table = $entry['table'] === null ? null : $this->lookup->byName($entry['table']);
                $allowed = $entry['command'] === ProcessFormat::MAIL
                    ? AppPermissions::can($user, Mail::PERMISSION, $appId)
                    : $table !== null && $table->app_id === $appId && AppPermissions::can($user, DocumentMailer::PERMISSION, $appId);

                if (! $allowed) {
                    $missing[] = $entry['command'].($entry['table'] === null ? '' : ': '.$entry['table']);
                }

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

    private function mayChangeStructure(User $user, string $command, ?string $target, int $appId): bool
    {
        return match ($command) {
            ProcessFormat::REPORT_CREATE => ($table = $target === null ? null : $this->lookup->byName($target)) !== null
                && $table->app_id === $appId && AppPermissions::can($user, 'reports.create', $appId) && DataAccess::allows($user, $table, 'view'),
            ProcessFormat::REPORT_UPDATE, ProcessFormat::REPORT_DELETE => Report::query()->keyed($target)->where('app_id', $appId)->exists()
                && AppPermissions::can($user, $command === ProcessFormat::REPORT_UPDATE ? 'reports.update' : 'reports.delete', $appId),
            ProcessFormat::MENU_CREATE => AppPermissions::can($user, 'menus.create', $appId),
            default => Menu::query()->keyed((string) $target)->where('app_id', $appId)->exists() && AppPermissions::can($user, 'menus.update', $appId),
        };
    }

    /** Name einer Auswertung bzw. eines Menüeintrags für die Meldung, sonst der Schlüssel. */
    private function structureName(string $command, string $target): string
    {
        return match ($command) {
            ProcessFormat::REPORT_UPDATE, ProcessFormat::REPORT_DELETE => Report::query()->keyed($target)->value('name') ?? $target,
            ProcessFormat::MENU_UPDATE => (string) (Menu::query()->keyed($target)->first()?->getTranslation('label', app()->getLocale()) ?? $target),
            default => $target,
        };
    }

    /** @param  array<string, mixed>  $document */
    private function mayStartWork(User $user, string $key, int $appId, array $document): bool
    {
        $type = app(WorkRegistry::class)->startable()[$key] ?? null;

        if (! $type instanceof DescribesParameters) {
            return false;
        }

        $blocks = array_filter(
            ProcessFormat::blocksOf((array) ($document['steps'] ?? []), ProcessFormat::WORK_START),
            static fn (array $block): bool => ($block['type'] ?? null) === $key,
        );
        $params = app(WorkParams::class);

        foreach ($blocks === [] ? [[]] : $blocks as $block) {
            if (! $type->authorizeStart($user, $appId, $params->literals($block, $type))) {
                return false;
            }
        }

        return true;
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
