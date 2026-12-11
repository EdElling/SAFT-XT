<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessDefinitions\Pages\ListProcessDefinitions;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Rules\Pages\CreateRule;
use App\Filament\Resources\Rules\Pages\EditRule;
use App\Filament\Resources\Rules\Pages\ListRules;
use App\Filament\Resources\Rules\RuleResource;
use App\Models\ProcessDefinition;
use App\Processes\ProcessService;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

/** Oberfläche „Automatisierung › Regeln“ (B-142 P2.1): Anlegen mit Versionen, Prüfen, Freigeben, Liste getrennt von den Läufen. */
final class RuleResourceTest extends RuleTestCase
{
    /** @return array<string, mixed> */
    private function full(): array
    {
        return $this->rule('kurs_voll', ['events' => ['created'], 'when' => 'kurs.belegt >= kurs.plaetze'], [
            ['id' => 'ablehnen', 'block' => 'reject', 'message' => 'Der Kurs {{kurs.titel}} ist voll.'],
        ], [['command' => 'record.search', 'table' => 'kurse']]);
    }

    public function test_creating_and_approving_a_rule_makes_it_act_on_its_table(): void
    {
        Livewire::test(CreateRule::class)
            ->fillForm([
                'app_id' => $this->rulesTable()->app_id,
                'key' => 'kurs_voll',
                'name' => ['de' => 'Kurs voll'],
                'document' => ProcessDefinitionForm::encode($this->full()),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $rule = ProcessDefinition::query()->where('key', 'kurs_voll')->sole();
        $this->assertSame('rule', $rule->kind);
        $this->assertFalse($rule->is_active);
        $this->assertSame([1], $rule->versions()->pluck('version')->all());
        $this->assertFalse(Permission::query()->where('name', 'processes.run.kurs_voll')->exists(), 'Regeln startet niemand.');

        Livewire::test(EditRule::class, ['record' => $rule->uuid])
            ->callAction('approve')
            ->assertNotified(__('rules.ui.approve.done', ['version' => 1]));

        $rule->refresh();
        $this->assertTrue($rule->is_active);
        $this->assertSame(1, $rule->current_version);
        $this->assertSame($this->rulesTable()->id, $rule->custom_table_id);

        $this->writer()->create($this->rulesTable(), ['name' => 'Anna', 'kurs' => $this->course]);
        $this->writer()->create($this->rulesTable(), ['name' => 'Ben', 'kurs' => $this->course]);
        $this->expectExceptionMessage('Der Kurs Gitarre ist voll.');
        $this->writer()->create($this->rulesTable(), ['name' => 'Cleo', 'kurs' => $this->course]);
    }

    public function test_an_invalid_rule_cannot_be_approved(): void
    {
        $document = $this->full();
        $document['effect'] = [['command' => 'record.update', 'table' => 'anmeldungen']];
        $rule = $this->defineRule($document, approve: false);

        Livewire::test(EditRule::class, ['record' => $rule->uuid])->callAction('approve');

        $this->assertNull($rule->refresh()->current_version);
        $this->assertFalse($rule->is_active);
    }

    public function test_rules_and_runs_are_listed_apart_and_a_rule_cannot_be_started(): void
    {
        $rule = $this->defineRule($this->full());
        $run = $this->define($this->dunning());

        Livewire::test(ListRules::class)->assertCanSeeTableRecords([$rule])->assertCanNotSeeTableRecords([$run]);
        Livewire::test(ListProcessDefinitions::class)->assertCanSeeTableRecords([$run])->assertCanNotSeeTableRecords([$rule]);

        $this->expectException(BusinessRuleException::class);
        app(ProcessService::class)->start($rule, [], $this->admin);
    }

    public function test_rules_need_the_right_to_manage_processes(): void
    {
        $this->actingAs($this->person(self::dataRights('view', 'update')));
        $this->assertFalse(RuleResource::canAccess());

        $this->actingAs($this->person([self::manage()], 'Verwaltung'));
        $this->assertTrue(RuleResource::canAccess());
    }
}
