<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\DataPermissions;
use App\DynamicData\Validation\RecordChecker;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Filament\Pages\DynamicDataPage;
use App\Filament\Resources\Rules\Pages\EditRule;
use App\Filament\Resources\Rules\RelationManagers\RuleRunsRelationManager;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\RuleRun;
use App\Models\WorkItem;
use App\Processes\ProcessValidator;
use App\Processes\Rules\RuleRegistry;
use App\Tasks\Types\RuleRunsPruneTask;
use App\Work\Types\RecordImportWork;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

/**
 * B-142 P2.3 (ARCHITECTURE Nr. 80): Pflichtfelder, die eine Regel beim Anlegen setzt, „Protokoll ausführlich“ mit den
 * letzten Ausführungen, Kürzen des Protokolls und der Import-Schalter „Regeln nicht ausführen“.
 */
class RuleProtocolTest extends RuleTestCase
{
    private function requiredDate(): void
    {
        $this->service()->addField($this->rulesTable(), ['name' => 'erfasst_am', 'label' => 'Erfasst am', 'type' => 'date', 'is_required' => true]);
        app(RuleRegistry::class)->flush();
    }

    /** @return list<array{0: string, 1: string}> */
    private function warnings(array $document): array
    {
        $result = app(ProcessValidator::class)->validate($document, (int) $this->rulesTable()->app_id);
        $this->assertSame([], $result->errors);

        return array_map(static fn (array $w): array => [$w['path'], $w['code']], $result->warnings);
    }

    public function test_a_required_field_set_by_a_rule_is_checked_after_the_rules(): void
    {
        $this->requiredDate();
        $this->defineRule($this->rule('erfassen', ['events' => ['created'], 'when' => "status = 'neu'"], [
            ['id' => 'heute', 'block' => 'set', 'values' => ['erfasst_am' => 'today()']],
        ]));
        $table = $this->rulesTable();
        $field = $table->fields->firstWhere('name', 'erfasst_am');

        // Vorab verlangt es niemand (Formular, Import, Befehle, Plugins), solange Regeln laufen; beim Ändern wie bisher.
        $this->assertTrue(app(RecordChecker::class)->hasDefault($table, $field));
        $this->assertFalse(app(RecordChecker::class)->hasDefault($table, $field, rules: false));
        $this->assertSame([], app(RecordChecker::class)->check($table, ['name' => 'A', 'erfasst_am' => ''], complete: true));

        $record = $this->writer()->create($table, ['name' => 'A', 'status' => 'neu']);
        $this->assertSame(now()->toDateString(), substr((string) $record->erfasst_am, 0, 10));

        try {
            $this->writer()->create($table, ['name' => 'B', 'status' => 'bestaetigt']);
            $this->fail('Bedingung falsch: Pflichtfeld bleibt leer.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('rules.required', $e->errorCode);
            $this->assertStringContainsString('„Erfasst am“', $e->getMessage());
            $this->assertStringContainsString('„Regel erfassen“', $e->getMessage());
        }

        // Ohne Regeln prüft der Schreibweg nichts Zusätzliches (wie bisher Formular bzw. Import).
        $this->writer()->create($table, ['name' => 'C'], WriteOptions::import()->withoutRules());
        $this->assertSame(2, $this->records('anmeldungen')->count());
    }

    public function test_the_warning_for_a_required_field_follows_events_and_condition(): void
    {
        $this->requiredDate();
        $set = [['id' => 'heute', 'block' => 'set', 'values' => ['erfasst_am' => 'today()']]];
        $effect = [['command' => 'record.update', 'table' => 'anmeldungen']];

        $this->assertSame([], $this->warnings($this->rule('a', ['events' => ['created']], $set, $effect)));
        $this->assertSame([['steps[0].values.erfasst_am', 'rules.required_set_condition']], $this->warnings($this->rule('b', ['events' => ['created'], 'when' => 'isblank(erfasst_am)'], $set, $effect)));
        $this->assertSame([['steps[0].values.erfasst_am', 'rules.required_set']], $this->warnings($this->rule('c', ['events' => ['updated']], $set, $effect)));
    }

    public function test_verbose_protocol_records_executed_and_skipped_runs_with_the_new_key(): void
    {
        $quiet = $this->defineRule($this->rule('still', ['events' => ['created']], [
            ['id' => 'b', 'block' => 'set', 'values' => ['bemerkung' => "'still'"]],
        ]));
        $verbose = $this->defineRule($this->rule('laut', ['events' => ['created'], 'when' => "status = 'neu'"], [
            ['id' => 'b', 'block' => 'set', 'values' => ['betrag' => '5']],
        ]), order: 1);
        $verbose->update(['log_verbose' => true]);
        app(RuleRegistry::class)->flush();

        $first = $this->writer()->create($this->rulesTable(), ['name' => 'A', 'status' => 'neu']);
        $this->writer()->create($this->rulesTable(), ['name' => 'B', 'status' => 'bestaetigt']);

        $this->assertSame(0, $quiet->ruleRuns()->count(), 'Ohne „Protokoll ausführlich“ nur Ablehnungen und Fehler.');
        $runs = $verbose->ruleRuns()->orderBy('id')->get();
        $this->assertSame([RuleRun::EXECUTED, RuleRun::SKIPPED], $runs->pluck('outcome')->all());
        $this->assertSame((string) $first->getKey(), $runs[0]->record_key, 'Schlüssel nach dem Einfügen nachgetragen.');
        $this->assertSame(['created', $this->admin->id, null], [$runs[0]->trigger, $runs[0]->user_id, $runs[0]->message]);
    }

    public function test_last_runs_are_listed_on_the_rule_without_record_values(): void
    {
        $definition = $this->defineRule($this->rule('voll', ['events' => ['created'], 'when' => "name = 'X'"], [
            ['id' => 'nein', 'block' => 'reject', 'message' => ['de' => 'Nein']],
        ]));

        try {
            $this->writer()->create($this->rulesTable(), ['name' => 'X', 'bemerkung' => 'geheim']);
        } catch (BusinessRuleException) {
        }

        Livewire::test(RuleRunsRelationManager::class, ['ownerRecord' => $definition, 'pageClass' => EditRule::class])
            ->assertCanSeeTableRecords($definition->ruleRuns()->get())
            ->assertSee('Abgelehnt')
            ->assertSee('Die Regel hat das Speichern abgelehnt.')
            ->assertDontSee('geheim');

        $this->actingAs($this->person(self::dataRights('view')));
        $this->assertFalse(RuleRunsRelationManager::canViewForRecord($definition, EditRule::class));
    }

    public function test_prune_task_deletes_old_rule_runs(): void
    {
        $definition = $this->defineRule($this->rule('alt', ['events' => ['created']], [
            ['id' => 'b', 'block' => 'set', 'values' => ['bemerkung' => "'x'"]],
        ]));
        $row = ['app_id' => $definition->app_id, 'process_definition_id' => $definition->id, 'version' => 1, 'table' => 'anmeldungen', 'trigger' => 'created', 'outcome' => RuleRun::EXECUTED];
        RuleRun::query()->insert([[...$row, 'created_at' => now()->subDays(40)], [...$row, 'created_at' => now()->subDays(5)]]);

        $result = app(RuleRunsPruneTask::class)->run([]);

        $this->assertSame(1, $result->data['deleted']);
        $this->assertSame(1, RuleRun::query()->count());
        $this->assertContains('rule_runs_prune', array_map(static fn (string $class): string => app($class)->key(), config('tasks.types')));
    }

    public function test_import_switch_skips_rules_only_for_those_who_manage_them(): void
    {
        $table = $this->rulesTable();
        $table->update(['import_enabled' => true]);
        $this->defineRule($this->rule('markieren', ['events' => ['created']], [
            ['id' => 'b', 'block' => 'set', 'values' => ['bemerkung' => "'durch Regel'"]],
        ]));
        $upload = static fn (string $name): UploadedFile => UploadedFile::fake()->createWithContent($name, "Name\nAlt 1\n");
        $dialog = fn (): mixed => Livewire::test(DynamicDataPage::class, ['table' => 'anmeldungen'])
            ->mountAction(TestAction::make('import_file')->table());

        $dialog()->fillForm(['file' => $upload('alt.csv')])->goToNextWizardStep()
            ->assertFormFieldVisible('without_rules')
            ->fillForm(['without_rules' => true])
            ->callMountedAction();

        $item = WorkItem::query()->where('type', RecordImportWork::KEY)->latest('id')->firstOrFail();
        $this->assertFalse($item->parameters['rules']);
        $this->assertNull($this->records('anmeldungen')->where('name', 'Alt 1')->value('bemerkung'));

        // Ohne „Prozesse: verwalten“: kein Schalter, auch ein untergeschobener Wert bleibt wirkungslos.
        $this->actingAs($this->person([...self::rights('anmeldungen', 'view', 'create', 'import')]));
        $dialog()->fillForm(['file' => $upload('neu.csv')])->goToNextWizardStep()
            ->assertFormFieldHidden('without_rules')
            ->fillForm(['without_rules' => true])
            ->callMountedAction();

        $this->assertSame('durch Regel', $this->records('anmeldungen')->where('name', 'Alt 1')->orderByDesc('id')->value('bemerkung'));
    }

    /** @return list<string> */
    private static function rights(string $table, string ...$actions): array
    {
        return array_map(static fn (string $action): string => DataPermissions::name($table, $action), $actions);
    }

    /** @return Builder<DynamicRecord> */
    private function records(string $table): Builder
    {
        return DynamicRecord::forTable($this->rulesTable($table))->newQuery()->withoutRowAccess();
    }

    public function test_log_verbose_is_saved_on_the_rule(): void
    {
        $definition = $this->defineRule($this->rule('s', ['events' => ['created']], [
            ['id' => 'b', 'block' => 'set', 'values' => ['bemerkung' => "'x'"]],
        ]));

        Livewire::test(EditRule::class, ['record' => $definition->uuid])
            ->fillForm(['log_verbose' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(ProcessDefinition::query()->findOrFail($definition->id)->log_verbose);
    }
}
