<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Exceptions\BusinessRuleException;
use App\Filament\Pages\DynamicDataPage;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\RuleRun;
use App\Models\User;
use App\Processes\ProcessValidator;
use App\Processes\Rules\RuleButton;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\Support\CoversReadSite;

/** Knopf einer Regel (B-142 P2.4, PROCESSES.md Frage 40, ARCHITECTURE Nr. 82): Regel ohne Speichern mit `manual`. */
#[CoversReadSite('app/Processes/Rules/RuleButton.php')]
final class RuleManualTest extends RuleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->service()->createTable(['name' => 'bestaetigungen', 'label' => 'Bestätigungen'], [
            ['name' => 'anmeldung', 'label' => 'Anmeldung', 'type' => 'relation', 'options' => ['table' => 'anmeldungen', 'display_field' => 'name']],
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string', 'is_unique' => true],
        ]);
    }

    /** @param  array<string, mixed>  $values */
    private function button(array $values = [], string $when = "status = 'bestaetigt'"): ProcessDefinition
    {
        return $this->defineRule($this->rule('bestaetigung_erzeugen', ['events' => ['manual'], 'when' => $when], [
            ['id' => 'anlegen', 'block' => 'command', 'command' => 'record.create', 'table' => 'bestaetigungen', 'unless_linked' => 'anmeldung', 'values' => $values],
        ], phase: 'after'));
    }

    private function enrol(string $name, string $status = 'bestaetigt'): DynamicRecord
    {
        return $this->writer()->create($this->rulesTable(), ['name' => $name, 'kurs' => $this->course, 'status' => $status]);
    }

    private function confirmations(): int
    {
        return DynamicRecord::forTable($this->rulesTable('bestaetigungen'))->newQuery()->withoutRowAccess()->count();
    }

    /** @return array{executed: int, skipped: int} */
    private function press(ProcessDefinition $rule, array $keys, ?User $user = null): array
    {
        return app(RuleButton::class)->press($rule, $this->rulesTable(), $keys, $user ?? $this->admin);
    }

    /** @return list<string> */
    private function codes(array $document): array
    {
        return array_column(app(ProcessValidator::class)->validate($document, (int) $this->rulesTable()->app_id)->toArray()['errors'], 'code');
    }

    public function test_manual_stands_alone_after_saving_and_without_fields(): void
    {
        $steps = [['id' => 'info', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => 'x']];

        $this->assertContains('rules.manual_alone', $this->codes($this->rule('a', ['events' => ['manual', 'updated']], $steps, phase: 'after')));
        $this->assertContains('rules.manual_phase', $this->codes($this->rule('b', ['events' => ['manual']], [['id' => 'x', 'block' => 'reject', 'message' => 'x']])));
        $this->assertContains('rules.fields_updated', $this->codes($this->rule('c', ['events' => ['manual'], 'fields' => ['status']], $steps, phase: 'after')));
        $this->assertSame([], $this->codes($this->rule('d', ['events' => ['manual']], $steps, effect: [['command' => 'notify']], phase: 'after')));
    }

    public function test_press_runs_the_commands_for_the_chosen_records_and_skips_where_the_condition_is_false(): void
    {
        $rule = $this->button();
        $anna = $this->enrol('Anna');
        $ben = $this->enrol('Ben', 'neu');
        $this->assertSame(0, $this->confirmations(), 'Speichern löst den Knopf nicht aus');

        $this->assertSame(['executed' => 1, 'skipped' => 1], $this->press($rule, [$anna->id, $ben->id]));
        $this->assertSame(1, $this->confirmations());

        $runs = RuleRun::query()->orderBy('id')->get();
        $this->assertSame([['manual', 'executed'], ['manual', 'skipped']], $runs->map(static fn (RuleRun $run): array => [$run->trigger, $run->outcome])->all());

        $confirmation = DynamicRecord::forTable($this->rulesTable('bestaetigungen'))->newQuery()->withoutRowAccess()->sole();
        $created = Activity::query()->where('subject_type', $confirmation->getMorphClass())->where('event', 'created')->sole();
        $this->assertStringStartsWith('rule:', (string) $created?->properties['run']);
        $this->assertSame('bestaetigung_erzeugen', $created?->properties['rule']['key']);
    }

    public function test_the_page_names_the_precondition_when_the_button_ran_for_no_record(): void
    {
        $rule = $this->button();
        $ben = $this->enrol('Ben', 'neu');

        Livewire::test(DynamicDataPage::class, ['table' => 'anmeldungen'])
            ->callAction(TestAction::make('ruleButton'.$rule->id)->table($ben))
            ->assertNotified(Notification::make()->warning()->persistent()
                ->title(__('rules.button.none', ['name' => $rule->displayName()]))
                ->body(e('Die Voraussetzung trifft für diesen Datensatz nicht zu.').'<br>'.e("Voraussetzung: status = 'bestaetigt'")));

        $this->assertSame(0, $this->confirmations());
    }

    public function test_one_failing_record_rolls_back_the_whole_click(): void
    {
        $rule = $this->button(['nummer' => "'fest'"]);
        $anna = $this->enrol('Anna');
        $ben = $this->enrol('Ben');

        try {
            $this->press($rule, [$anna->id, $ben->id]);
            $this->fail('Der zweite Datensatz verletzt die Eindeutigkeit.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('rules.failed', $e->errorCode);
        }

        $this->assertSame(0, $this->confirmations(), 'alles oder nichts');
    }

    public function test_the_button_has_its_own_permission_needs_the_table_and_skips_hidden_rows(): void
    {
        $rule = $this->button();
        $anna = $this->enrol('Anna');
        $hidden = $this->enrol('Geheim');
        $this->assertTrue(Permission::query()->where('name', 'processes.run.bestaetigung_erzeugen')->exists(), 'Recht je Regel nach der Freigabe');

        $role = Role::query()->create(['name' => 'sekretariat', 'guard_name' => 'web', 'app_id' => $this->rulesTable()->app_id]);
        $role->givePermissionTo(['data.anmeldungen.view']);
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $this->rulesTable()->id,
            'view_filter' => app(RowFilterAnalyzer::class)->compile("name <> 'Geheim'", $this->rulesTable())]);
        $person = User::factory()->create(['current_app_id' => $this->rulesTable()->app_id]);
        $person->assignRole($role);
        $this->actingAs($person);

        $this->assertSame([], RuleButton::available($this->rulesTable(), $person));

        try {
            $this->press($rule, [$anna->id], $person);
            $this->fail('Ohne Recht je Regel kein Knopf.');
        } catch (AuthorizationException) {
        }

        $role->givePermissionTo('processes.run.bestaetigung_erzeugen');
        $person = $person->fresh();
        $this->assertSame([$rule->id], array_map(static fn (ProcessDefinition $d): int => $d->id, RuleButton::available($this->rulesTable(), $person)));
        $this->assertSame(['executed' => 1, 'skipped' => 0], $this->press($rule, [$anna->id, $hidden->id], $person), 'Eine verborgene Zeile läuft nicht mit.');
        $this->assertSame(1, $this->confirmations());
    }
}
