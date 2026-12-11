<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataMenu;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessVersion;
use App\Models\User;
use App\Processes\ProcessApproval;
use App\Services\DynamicSchemaService;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Regeln (Bereich REG, B-142 P2.1, ARCHITECTURE Nr. 78): Menü und Liste getrennt von den Läufen, Prüfergebnis,
 * Zusammenfassung und Freigabe, Ablehnung beim Speichern in der Datenansicht mit dem Namen der Regel, Wert gesetzt.
 */
class RulesTest extends DuskTestCase
{
    private const string ADMIN = 'admin@example.com';

    private const string MODAL = 'mountedActionSchema0.';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->superAdmin(self::ADMIN);

        $table = app(DynamicSchemaService::class)->createTable(['name' => 'spesen', 'label' => 'Spesen'], [
            ['name' => 'zweck', 'label' => 'Zweck', 'type' => 'string'],
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
            ['name' => 'bemerkung', 'label' => 'Bemerkung', 'type' => 'string'],
            ['name' => 'erfasst_am', 'label' => 'Erfasst am', 'type' => 'date'],
        ]);
        app(DataMenu::class)->ensure($table);
    }

    private function table(): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName('spesen');
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     * @param  list<array<string, string>>  $effect
     */
    private function rule(string $key, string $name, string $when, array $steps, array $effect, bool $approve = true): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->table()->app_id, 'key' => $key, 'kind' => 'rule', 'name' => ['de' => $name],
            'description' => ['de' => 'Prüft Spesen beim Speichern.'],
        ]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => [
            'format' => 'saft-process/1', 'kind' => 'rule', 'key' => $key,
            'trigger' => ['on' => 'record', 'table' => 'spesen', 'events' => ['created', 'updated'], 'when' => $when],
            'phase' => 'before', 'effect' => $effect, 'steps' => $steps,
        ]]);

        if ($approve) {
            app(ProcessApproval::class)->approve($version, $this->admin);
        }

        return $definition->refresh();
    }

    private function receiptRule(bool $approve = true): ProcessDefinition
    {
        return $this->rule('beleg_pflicht', 'Beleg ab 1000', 'betrag > 1000 and isblank(bemerkung)', [
            ['id' => 'ablehnen', 'block' => 'reject', 'message' => ['de' => 'Spesen über 1000 ({{betrag}}) brauchen eine Bemerkung.']],
        ], [], $approve);
    }

    private function dateRule(bool $approve = true): ProcessDefinition
    {
        return $this->rule('heute', 'Erfassungsdatum', 'isblank(erfasst_am)', [
            ['id' => 'setzen', 'block' => 'set', 'values' => ['erfasst_am' => 'today()']],
        ], [['command' => 'record.update', 'table' => 'spesen']], $approve);
    }

    private function newExpense(Browser $browser, string $purpose, string $amount, ?string $remark = null): Browser
    {
        $this->clickVisibleButton($browser, 'Neuer Datensatz')->waitFor('input[id="'.self::MODAL.'zweck"]', 15)
            ->type('input[id="'.self::MODAL.'zweck"]', $purpose)
            ->type('input[id="'.self::MODAL.'betrag"]', $amount);

        if ($remark !== null) {
            $browser->type('input[id="'.self::MODAL.'bemerkung"]', $remark);
        }

        return $this->clickVisibleButton($browser, 'Erstellen');
    }

    /** REG-01 */
    public function test_menu_and_list_keep_rules_apart_from_runs(): void
    {
        $this->receiptRule();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Regeln')
                ->visit('/admin/rules')
                ->waitForText('Beleg ab 1000', 15)
                ->assertSee('beleg_pflicht')
                ->assertSee('Spesen')
                ->visit('/admin/process-definitions')
                ->waitForText('Läufe', 15)
                ->assertDontSee('Beleg ab 1000');
        });
    }

    /** REG-02 */
    public function test_check_summary_and_approval(): void
    {
        $definition = $this->dateRule(approve: false);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)->visit('/admin/rules')->waitForText('Erfassungsdatum', 15);
            $this->clickRow($browser, 'Erfassungsdatum')
                ->waitFor('[data-process-summary]', 15)
                ->assertSeeIn('[data-process-summary]', 'Prüft Spesen beim Speichern.')
                ->assertSeeIn('[data-process-summary]', 'Wenn in „Spesen“ ein Datensatz angelegt oder geändert wird')
                ->assertSeeIn('[data-process-summary]', 'setze Erfasst am auf today()');

            $browser->script('window.scrollTo(0, 0);');
            $this->clickVisibleButton($browser, 'Version 1 freigeben')
                ->waitForText('Datensätze ändern: Spesen (record.update)', 10)
                ->pause(600);
            $this->clickVisibleButton($browser, 'Freigeben')
                ->waitForText(__('rules.ui.approve.done', ['version' => 1]), 15);

            $this->assertSame(1, $definition->refresh()->current_version);
            $this->assertTrue($definition->is_active);
            $this->assertSame($this->table()->id, $definition->custom_table_id);
        });
    }

    /** REG-03 */
    public function test_rejection_in_the_data_view_names_the_rule_and_saves_nothing(): void
    {
        $this->receiptRule();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/spesen')->waitForText('Neuer Datensatz', 15);
            $this->newExpense($browser, 'Hotel', '1200')
                ->waitForText('brauchen eine Bemerkung. (Regel „Beleg ab 1000“)', 15)
                ->assertSee('1200');
            $this->assertSame(0, DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->count());

            $browser->type('input[id="'.self::MODAL.'bemerkung"]', 'Kongress');
            $this->clickVisibleButton($browser, 'Erstellen')->waitForText('Hotel', 15);
            $this->assertSame(1, DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->count());
        });
    }

    /** REG-04 */
    public function test_a_rule_sets_an_empty_date(): void
    {
        $this->dateRule();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/spesen')->waitForText('Neuer Datensatz', 15);
            $this->newExpense($browser, 'Zug', '80')
                ->waitForText(now()->format('d.m.Y'), 15);
        });

        $this->assertSame(now()->toDateString(), substr((string) DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->sole()->getAttribute('erfasst_am'), 0, 10));
    }
}
