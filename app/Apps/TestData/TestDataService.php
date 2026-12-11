<?php

declare(strict_types=1);

namespace App\Apps\TestData;

use App\Ai\Agent\AgentMode;
use App\Ai\AiConfig;
use App\Ai\AiUsage;
use App\Apps\AppPermissions;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\AppTestData;
use App\Models\AppTestDataRecord;
use App\Models\User;
use App\Models\WorkItem;
use App\Settings\AppSettings;
use App\Work\Types\TestDataRemoveWork;
use App\Work\Types\TestDataWork;
use App\Work\WorkService;
use Illuminate\Support\Str;

/**
 * Schritt „Testdaten“ der Seite „App gestalten“ (B-241, ARCHITECTURE Nr. 75): wer darf, Start der Arbeiten
 * „Testdaten erzeugen“ und „Testdaten entfernen“, Stand der Testdaten einer App.
 */
final readonly class TestDataService
{
    /** Schlüssel des Schritts auf der Seite „App gestalten“ (nach den Schritten aus DesignSteps). */
    public const string STEP = 'testdata';

    public function __construct(
        private AiConfig $config,
        private AppSettings $settings,
        private WorkService $work,
        private TestDataPlanner $planner,
    ) {}

    public function planner(): TestDataPlanner
    {
        return $this->planner;
    }

    /** Erzeugen: KI eingerichtet und eingeschaltet, `assistant.design` in der App (Rechte je Tabelle zeigt der Planer). */
    public function canCreate(?User $user, ?App $app): bool
    {
        return $this->canRemove($user, $app) && $this->config->configured() && $this->settings->ai_assistant_enabled;
    }

    /** Entfernen: `assistant.design` in der App (das Recht „löschen“ prüft die Arbeit je Tabelle), ohne KI. */
    public function canRemove(?User $user, ?App $app): bool
    {
        return $user instanceof User && $app instanceof App && AppPermissions::can($user, AgentMode::Design->permission(), $app->id);
    }

    /**
     * Testdaten erzeugen lassen.
     *
     * @param  array<string, int>  $selection  Tabellenname => Anzahl
     *
     * @throws BusinessRuleException mit einer Meldung für die Anzeige
     */
    public function start(User $user, App $app, array $selection, string $hint): WorkItem
    {
        if (! $this->canCreate($user, $app)) {
            throw new BusinessRuleException(__('assistant.errors.not_available'));
        }

        if (($limit = AiUsage::limitMessage($user)) !== null) {
            throw new BusinessRuleException($limit);
        }

        if ($this->openWork($app) !== null) {
            throw new BusinessRuleException(__('app_design.testdata.errors.busy'));
        }

        $hint = trim($hint);

        if (mb_strlen($hint) > 1000) {
            throw new BusinessRuleException(__('assistant.errors.prompt_length', ['max' => 1000]));
        }

        $selection = array_filter(array_map('intval', $selection), static fn (int $count): bool => $count > 0);

        if (($problems = $this->planner->validate($app, $user, $selection)) !== []) {
            throw new BusinessRuleException(implode(' ', $problems));
        }

        $tables = [];

        foreach ($this->planner->tables($app, $user) as $entry) {
            if (isset($selection[$entry['table']->name])) {
                $tables[] = ['table' => $entry['table']->name, 'count' => $selection[$entry['table']->name]];
            }
        }

        $head = AppTestData::query()->create([
            'app_id' => $app->id,
            'run' => AppTestData::RUN_PREFIX.Str::uuid(),
            'hint' => $hint === '' ? null : $hint,
            'created_by' => $user->id,
        ]);

        return $this->work->start(TestDataWork::KEY, ['test_data_id' => $head->id, 'tables' => $tables], $user, $app->id);
    }

    /** @throws BusinessRuleException */
    public function remove(User $user, App $app): WorkItem
    {
        if (! $this->canRemove($user, $app)) {
            throw new BusinessRuleException(__('assistant.errors.not_available'));
        }

        if ($this->openWork($app) !== null) {
            throw new BusinessRuleException(__('app_design.testdata.errors.busy'));
        }

        if ($this->counts($app) === []) {
            throw new BusinessRuleException(__('app_design.testdata.errors.none'));
        }

        return $this->work->start(TestDataRemoveWork::KEY, ['app_id' => $app->id], $user, $app->id);
    }

    /** Offene Arbeit „Testdaten erzeugen“ oder „entfernen“ der App. */
    public function openWork(App $app): ?WorkItem
    {
        return WorkItem::query()->whereIn('type', [TestDataWork::KEY, TestDataRemoveWork::KEY])->where('app_id', $app->id)
            ->whereIn('status', WorkItem::OPEN)->latest('id')->first();
    }

    /** @return array<int, int> Tabelle (id) => Anzahl Testdatensätze */
    public function counts(App $app): array
    {
        return AppTestDataRecord::query()->whereHas('app_test_data', static fn ($q) => $q->where('app_id', $app->id))
            ->pluck('custom_table_id')->countBy()->all();
    }

    public function latest(App $app): ?AppTestData
    {
        return AppTestData::query()->with('user')->where('app_id', $app->id)->latest('id')->first();
    }
}
