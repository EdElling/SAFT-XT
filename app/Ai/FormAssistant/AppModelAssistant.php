<?php

declare(strict_types=1);

namespace App\Ai\FormAssistant;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentLoop;
use App\Ai\Agent\AgentMessage;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\AppModelProfile;
use App\Ai\AiConfig;
use App\Ai\AiUsage;
use App\Ai\Proposals\AppModelProposal;
use App\Apps\AppPermissions;
use App\Apps\Concept\AppConcepts;
use App\Apps\CurrentApp;
use App\Apps\Definition\AppInstaller;
use App\Apps\Designer\DraftTranslator;
use App\Apps\Update\ChangeExecutor;
use App\Apps\Update\ChangePlan;
use App\Apps\Update\ChangePlanner;
use App\Apps\Update\ChangeStep;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\AssistantSession;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Settings\AppSettings;
use App\Work\Types\AppModelApplyWork;
use App\Work\Types\AssistantTurnWork;
use App\Work\WorkService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Assistent · Gestalten, Schritt „Datenmodell“ (B-051 P6b.1a, APPS.md §7.1, AI_AGENTS.md §13): eine Sitzung im Modus
 * Gestalten mit dem Kontext `{assistant: app_model, step: datamodel, subject}`; ohne App entsteht eine neue, mit App
 * wird sie ergänzt. Jede Runde ist die Arbeit AssistantTurnWork mit dem Profil AppModelProfile. Den eingefrorenen
 * Vorschlag wendet die Person an: erzeugen bzw. ergänzen über die Arbeit AppModelApplyWork (übersetzen, dann installieren
 * bzw. den Änderungsplan ausführen).
 */
final class AppModelAssistant
{
    public function __construct(
        private readonly AiConfig $config,
        private readonly AppSettings $settings,
        private readonly WorkService $work,
        private readonly AppModelProposal $proposal,
    ) {}

    /**
     * KI eingerichtet, Hauptschalter an; neue App: Recht *KI-Assistent: App-Designer* (Profil), bestehende App: *App
     * gestalten* und Tabellen anlegen in dieser App.
     */
    public function availableFor(?User $user, ?int $appId): bool
    {
        if (! $user instanceof User || ! $this->config->configured() || ! $this->settings->ai_assistant_enabled) {
            return false;
        }

        return $appId === null
            ? $user->can('apps.design')
            : AppPermissions::can($user, AgentMode::Design->permission(), $appId) && AppPermissions::can($user, 'custom_tables.create', $appId);
    }

    /**
     * Frage stellen; ohne Sitzung beginnt eine neue. Startet die Runde als Arbeit.
     *
     * @throws BusinessRuleException mit einer Meldung für die Anzeige
     */
    public function ask(User $user, ?AssistantSession $session, ?int $appId, string $prompt): AssistantSession
    {
        if (! $this->availableFor($user, $appId)) {
            throw new BusinessRuleException(__('assistant.errors.not_available'));
        }

        $prompt = trim($prompt);

        if ($prompt === '' || mb_strlen($prompt) > 4000) {
            throw new BusinessRuleException(__($prompt === '' ? 'assistant.errors.prompt_empty' : 'assistant.errors.prompt_length', ['max' => 4000]));
        }

        if (($limit = AiUsage::limitMessage($user)) !== null) {
            throw new BusinessRuleException($limit);
        }

        if ($session !== null) {
            if ($session->app_id !== $appId || AppModelProposal::meta($session, 'created_app_id') !== null) {
                throw new BusinessRuleException(__('app_designer.model.errors.closed'));
            }

            if ($this->openWork($session) !== null) {
                throw new BusinessRuleException(__('assistant_chat.errors.busy'));
            }

            if (app(AgentLoop::class)->overBudget($session)) {
                throw new BusinessRuleException(__('assistant_chat.errors.budget'));
            }
        }

        $session ??= $this->start($user, $appId, $prompt);
        $session->assistant_messages()->create(['role' => AgentMessage::USER, 'blocks' => AgentMessage::userText($prompt)->toArray()['blocks']]);
        $session->forceFill(['work_item_id' => $this->work->start(AssistantTurnWork::KEY, ['session_id' => $session->id], $user, $appId)->id])->saveQuietly();
        $session->touch();

        return $session;
    }

    /** Neue Sitzung (z. B. um ein Fachkonzept vor der ersten Frage abzulegen). */
    public function start(User $user, ?int $appId, string $title = ''): AssistantSession
    {
        if (! $this->availableFor($user, $appId)) {
            throw new BusinessRuleException(__('assistant.errors.not_available'));
        }

        return AssistantSession::query()->create([
            'user_id' => $user->getKey(),
            'app_id' => $appId,
            'mode' => AgentMode::Design->value,
            'context' => ['assistant' => AppModelProfile::ASSISTANT, 'step' => AppModelProfile::STEP, 'subject' => $appId === null ? null : (string) $appId],
            'title' => Str::limit(preg_replace('/\s+/u', ' ', $title) ?: __('app_designer.untitled'), 120),
            'language' => app()->getLocale(),
        ]);
    }

    /** Letzte offene Sitzung der Person (zu einer App bzw. für eine neue App). */
    public function latest(User $user, ?int $appId): ?AssistantSession
    {
        return $this->query($user)
            ->when($appId === null, static fn (Builder $q) => $q->whereNull('app_id'), static fn (Builder $q) => $q->where('app_id', $appId))
            ->whereNull('draft->created_app_id')
            ->latest('updated_at')->latest('id')->first();
    }

    /** @return list<AssistantSession> offene Entwürfe neuer Apps der Person, neueste zuerst */
    public function drafts(User $user): array
    {
        return $this->query($user)->whereNull('app_id')->whereNull('draft->created_app_id')->latest('updated_at')->limit(50)->get()->all();
    }

    public function find(User $user, ?int $id): ?AssistantSession
    {
        return $id === null ? null : $this->query($user)->find($id);
    }

    public function openWork(AssistantSession $session): ?WorkItem
    {
        return $session->work_item_id === null ? null
            : WorkItem::query()->whereKey($session->work_item_id)->whereIn('status', WorkItem::OPEN)->first();
    }

    /** @return list<array{role: string, kind: string|null, text: string, html?: string, meta: array<string, mixed>}> */
    public function entries(?AssistantSession $session): array
    {
        return app(ProcessFormAssistant::class)->entries($session);
    }

    /**
     * Vorschlag anwenden: als Arbeit übersetzen, dann erzeugen bzw. ergänzen.
     *
     * @throws BusinessRuleException ohne offenen Vorschlag oder ohne Recht
     */
    public function apply(User $user, AssistantSession $session, ?string $name = null, ?string $prefix = null): WorkItem
    {
        $this->assertApplicable($user, $session);

        if (($open = WorkItem::query()->where('type', AppModelApplyWork::KEY)->whereIn('status', WorkItem::OPEN)->where('parameters->session_id', $session->id)->first()) !== null) {
            return $open;
        }

        return $this->work->start(AppModelApplyWork::KEY, array_filter(['session_id' => $session->id, 'name' => $name, 'prefix' => $prefix], static fn (mixed $v): bool => $v !== null && $v !== ''), $user, $session->app_id);
    }

    /** @throws BusinessRuleException */
    public function assertApplicable(User $user, AssistantSession $session): void
    {
        if ($session->user_id !== $user->id || ! $this->availableFor($user, $session->app_id)) {
            throw new BusinessRuleException(__('assistant.errors.not_available'));
        }

        if (! AppModelProposal::pending($session)) {
            throw new BusinessRuleException(__('app_designer.model.errors.no_proposal'));
        }
    }

    /**
     * Anwenden, Teil 1: neu prüfen, die fehlenden Sprachen der neuen Bezeichnungen übersetzen und, beim Ergänzen, den
     * Plan mit dem eingefrorenen vergleichen. Liefert die Definition für Teil 2.
     *
     * @return array{definition: array<string, mixed>, warning: string|null}
     *
     * @throws BusinessRuleException
     */
    public function prepare(User $user, AssistantSession $session): array
    {
        $this->assertApplicable($user, $session);
        $context = AgentContext::of($session, $user);
        $compiled = $this->proposal->compile(AppModelProposal::draft($session), $context);

        if ($compiled['problems'] !== [] || $compiled['definition'] === null) {
            throw new BusinessRuleException(implode(' ', $compiled['problems']));
        }

        if ($session->app_id !== null && AppModelProposal::signature($compiled['plan']) !== (array) (AppModelProposal::meta($session, 'proposed')['steps'] ?? [])) {
            throw new BusinessRuleException(__('app_designer.errors.stale'));
        }

        $translator = app(DraftTranslator::class);

        if ($session->app_id === null) {
            $translated = $translator->translate($user, $compiled['definition']);

            return ['definition' => $translated['definition'], 'warning' => $translated['warning']];
        }

        return $this->translateAdditions($user, $compiled['definition'], AppModelProposal::draft($session));
    }

    /**
     * Anwenden, Teil 2 einer neuen App: installieren (Name aus dem Dialog, anderes Präfix als Kopie), aktivieren,
     * Fachrolle, Fachkonzept übergeben, in die App wechseln.
     *
     * @param  array<string, mixed>  $definition
     *
     * @throws BusinessRuleException
     */
    public function install(User $user, AssistantSession $session, array $definition, ?string $name = null, ?string $prefix = null): App
    {
        $this->assertApplicable($user, $session);
        $locale = app()->getLocale();
        $prefix = filled($prefix) ? strtolower(trim((string) $prefix)) : (string) $definition['app']['prefix'];

        if (filled($name) && trim((string) $name) !== (string) ($definition['app']['name'][$locale] ?? '')) {
            $definition['app']['name'] = [...(array) $definition['app']['name'], $locale => trim((string) $name)];
        }

        $copy = $prefix !== $definition['app']['prefix'] ? ['name' => (string) ($definition['app']['name'][$locale] ?? reset($definition['app']['name'])), 'prefix' => $prefix] : null;
        $app = app(AppInstaller::class)->install($definition, $copy, $user);
        $app->forceFill(['is_active' => true])->save();

        if (! $user->isSuperAdmin() && ($role = Role::query()->where('app_id', $app->id)->first()) !== null) {
            $user->assignRole($role);
        }

        app(AppConcepts::class)->transfer($session, $app);
        AppModelProposal::store($session, AppModelProposal::draft($session), [
            'applied' => AppModelProposal::meta($session, 'proposed')['hash'] ?? null,
            'created_app_id' => $app->id,
            'last' => ['at' => now()->toIso8601String(), 'new_app' => true, 'tables' => (array) ($definition['tables'] ?? []), 'external_tables' => (array) ($definition['external_tables'] ?? [])],
        ]);
        app(CurrentApp::class)->switch($user->refresh(), $app);

        return $app;
    }

    /**
     * Anwenden, Teil 2 beim Ergänzen: den Plan der übersetzten Definition ausführen, ohne neuen Ausgangsstand (die
     * Ergänzungen gelten danach als lokale Anpassungen der App).
     *
     * @param  array<string, mixed>  $definition
     * @return array{steps: list<string>, tables: int, fields: int} ausgeführte Schritte, neue Tabellen, neue Felder vorhandener Tabellen
     *
     * @throws BusinessRuleException
     */
    public function extend(User $user, AssistantSession $session, array $definition): array
    {
        $this->assertApplicable($user, $session);
        $app = App::query()->findOrFail((int) $session->app_id);
        $plan = app(ChangePlanner::class)->plan($app, $definition, $user);

        foreach ($plan->steps as $step) {
            if (! AppModelProposal::isAddition($step)) {
                throw new BusinessRuleException(__('app_designer.errors.only_additions', ['step' => $step->label]));
            }
        }

        $result = app(ChangeExecutor::class)->apply($app, $plan, array_map(static fn (ChangeStep $s): string => $s->id, $plan->selectable()), false, $user, package: false);
        $created = static fn (string $kind): int => count(array_filter($plan->steps, static fn (ChangeStep $s): bool => $s->kind === $kind && $s->action === ChangeStep::CREATE));
        AppModelProposal::store($session, [], ['applied' => AppModelProposal::meta($session, 'proposed')['hash'] ?? null, 'proposed' => null, 'last' => self::lastExtension($definition, $plan)]);

        return ['steps' => $result['steps'], 'tables' => $created('table'), 'fields' => $created('field')];
    }

    /**
     * Nur die neuen Bezeichnungen übersetzen: neue Tabellen, neue Felder vorhandener Tabellen und ihre Menüeinträge.
     * Vorhandene Texte bleiben unberührt (sonst entstünden Änderungsschritte, die der Assistent nicht macht).
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $model
     * @return array{definition: array<string, mixed>, warning: string|null}
     */
    private function translateAdditions(User $user, array $definition, array $model): array
    {
        $newTables = array_map(static fn (array $t): string => (string) ($t['name'] ?? ''), array_filter((array) ($model['tables'] ?? []), 'is_array'));
        $newFields = array_map(static fn (mixed $fields): int => count((array) $fields), (array) ($model['fields'] ?? []));
        $mini = ['app' => [], 'tables' => [], 'menus' => []];
        $places = ['tables' => [], 'menus' => []];

        foreach ((array) $definition['tables'] as $i => $table) {
            $name = (string) ($table['name'] ?? '');

            if (in_array($name, $newTables, true)) {
                $mini['tables'][] = $table;
                $places['tables'][] = [$i, null];
            } elseif (($count = $newFields[$name] ?? 0) > 0) {
                $mini['tables'][] = ['label' => null, 'description' => null, 'fields' => array_slice((array) $table['fields'], -$count)];
                $places['tables'][] = [$i, $count];
            }
        }

        foreach ((array) $definition['menus'] as $i => $menu) {
            if (in_array((string) ($menu['target']['table'] ?? ''), $newTables, true) && ($menu['target']['type'] ?? null) === 'data') {
                $mini['menus'][] = $menu;
                $places['menus'][] = $i;
            }
        }

        $translated = app(DraftTranslator::class)->translate($user, $mini);

        foreach ($places['tables'] as $j => [$i, $count]) {
            if ($count === null) {
                $definition['tables'][$i] = $translated['definition']['tables'][$j];
            } else {
                array_splice($definition['tables'][$i]['fields'], -$count, $count, $translated['definition']['tables'][$j]['fields']);
            }
        }

        foreach ($places['menus'] as $j => $i) {
            $definition['menus'][$i] = $translated['definition']['menus'][$j];
        }

        return ['definition' => $definition, 'warning' => $translated['warning']];
    }

    /**
     * Zuletzt angewendetes Datenmodell der App zur Ansicht (neue App oder Ergänzung): `{at, new_app, tables, new}`.
     *
     * @return array<string, mixed>|null
     */
    public function lastApplied(User $user, int $appId): ?array
    {
        $session = $this->query($user)
            ->where(static fn (Builder $q) => $q->where('draft->created_app_id', $appId)->orWhere(static fn (Builder $q) => $q->where('app_id', $appId)->whereNotNull('draft->last')))
            ->latest('updated_at')->latest('id')->first();
        $last = AppModelProposal::meta($session, 'last');

        return is_array($last) ? $last : null;
    }

    /**
     * Was eine Ergänzung angelegt hat: neue Tabellen ganz, vorhandene nur mit ihren neuen Feldern.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    private static function lastExtension(array $definition, ChangePlan $plan): array
    {
        $created = static fn (string $kind): array => array_map(static fn (ChangeStep $s): string => $s->key, array_values(array_filter($plan->steps, static fn (ChangeStep $s): bool => $s->kind === $kind && $s->action === ChangeStep::CREATE)));
        $newTables = $created('table');
        $newFields = $created('field');
        $tables = [];

        foreach ((array) ($definition['tables'] ?? []) as $table) {
            if (in_array((string) ($table['key'] ?? ''), $newTables, true)) {
                $tables[] = $table;

                continue;
            }

            $fields = array_values(array_filter((array) ($table['fields'] ?? []), static fn (array $f): bool => in_array((string) ($f['key'] ?? ''), $newFields, true)));

            if ($fields !== []) {
                $tables[] = [...$table, 'fields' => $fields];
            }
        }

        return [
            'at' => now()->toIso8601String(),
            'new_app' => false,
            'tables' => $tables,
            'new' => array_values(array_map(static fn (array $t): string => (string) $t['name'], array_filter($tables, static fn (array $t): bool => in_array((string) ($t['key'] ?? ''), $newTables, true)))),
        ];
    }

    /** @return Builder<AssistantSession> */
    private function query(User $user): Builder
    {
        return AssistantSession::query()->ownedBy($user)
            ->where('mode', AgentMode::Design->value)
            ->where('context->assistant', AppModelProfile::ASSISTANT);
    }
}
