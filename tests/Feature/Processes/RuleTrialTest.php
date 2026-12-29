<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Rules\Pages\EditRule;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessVersion;
use App\Models\RowRestriction;
use App\Models\RuleRun;
use App\Processes\Rules\RuleTrial;
use Livewire\Livewire;
use Tests\Support\CoversReadSite;

/** Probelauf einer Regel (B-142 P2.2, RULES.md §10.1, ARCHITECTURE Nr. 79): Fassung im Editor, nichts gespeichert. */
#[CoversReadSite('app/Processes/Rules/RuleTrial.php')]
#[CoversReadSite('app/Filament/Resources/Rules/Actions/RuleTrialAction.php')]
final class RuleTrialTest extends RuleTestCase
{
    public function test_trial_runs_the_editor_version_and_keeps_nothing(): void
    {
        $definition = ProcessDefinition::query()->create(['app_id' => $this->rulesTable()->app_id, 'key' => 'kurs_voll', 'kind' => 'rule', 'name' => ['de' => 'Kurs voll']]);
        ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $this->rule('kurs_voll', ['events' => ['updated']], [
            ['id' => 'nein', 'block' => 'reject', 'message' => 'alt'],
        ])]);
        $anna = $this->writer()->create($this->rulesTable(), ['name' => 'Anna', 'kurs' => $this->course, 'status' => 'neu']);
        $edited = $this->rule('kurs_voll', ['events' => ['updated'], 'when' => "changed(status) and status = 'bestaetigt'"], [
            ['id' => 'nein', 'block' => 'reject', 'message' => 'Bestätigen geht nur im Sekretariat.'],
        ], [['command' => 'record.search', 'table' => 'anmeldungen']]);

        Livewire::test(EditRule::class, ['record' => $definition->uuid])
            ->set('data.document', ProcessDefinitionForm::encode($edited))
            ->callAction('trial', ['event' => 'updated', 'record' => $anna->id, 'changes' => [['field' => 'status', 'value' => 'bestaetigt']]])
            ->assertHasNoActionErrors()
            ->assertNotified('Probelauf: nichts gespeichert');

        $lines = app(RuleTrial::class)->run($definition, $edited, $this->admin, 'updated', $anna->id, ['status' => 'bestaetigt']);
        $body = implode("\n", array_column($lines, 'text'));
        $this->assertStringContainsString('Regel „Kurs voll“: Bedingung erfüllt', $body);
        $this->assertStringContainsString('Bestätigen geht nur im Sekretariat. (Regel „Kurs voll“)', $body);
        $this->assertSame('neu', DynamicRecord::forTable($this->rulesTable())->newQuery()->withoutRowAccess()->find($anna->id)?->status);
        $this->assertSame(0, RuleRun::query()->count(), 'ein Probelauf schreibt kein Protokoll');
        $this->assertNull($definition->refresh()->current_version, 'nicht freigegeben, nicht gespeichert');
    }

    /** B-305: Die Zeile des Befehls steht vor den Folgeregeln, die er auslöst; die gestoppte Wiederholung liest sich nicht als „übersprungen“. */
    public function test_trial_lists_the_change_before_the_rules_it_triggers(): void
    {
        $anna = $this->writer()->create($this->rulesTable(), ['name' => 'Anna', 'kurs' => $this->course, 'status' => 'neu']);
        $document = $this->rule('zum_kurs', ['events' => ['updated'], 'fields' => ['bemerkung']], [
            ['id' => 'kurs', 'block' => 'command', 'command' => 'record.update', 'table' => 'kurse', 'record' => 'kurs', 'values' => ['titel' => 'bemerkung']],
        ], phase: 'after');
        $definition = $this->defineRule($document);
        $this->defineRule($this->rule('zu_den_anmeldungen', ['table' => 'kurse', 'events' => ['updated'], 'fields' => ['titel']], [
            ['id' => 'kinder', 'block' => 'command', 'command' => 'record.update', 'children' => 'anmeldungen', 'values' => ['bemerkung' => "'Neu'"]],
        ], phase: 'after'));

        $lines = app(RuleTrial::class)->run($definition, $definition->currentVersion()->document(), $this->admin, 'updated', $anna->id, ['bemerkung' => 'Harfe']);

        $this->assertSame([
            [0, 'Regel „Regel zum_kurs“: Bedingung erfüllt', 'info'],
            [1, 'würde den verknüpften Datensatz in „Kurse“ ändern', 'success'],
            [1, 'Regel „Regel zu_den_anmeldungen“: Bedingung erfüllt', 'info'],
            [2, '„Anmeldungen“: 1 Kind-Datensätze, davon 1 geändert', 'success'],
            [2, 'Die Änderung löst Regel „Regel zum_kurs“ erneut aus; sie läuft je Speichern und Datensatz nur einmal', 'info'],
        ], array_map(static fn (array $line): array => [$line['depth'], $line['text'], $line['tone']], $lines));
    }

    public function test_trial_only_offers_and_accepts_records_the_person_sees(): void
    {
        $document = $this->rule('kurs_voll', ['events' => ['updated']], [['id' => 'nein', 'block' => 'reject', 'message' => 'Nein.']]);
        $definition = $this->defineRule($document, approve: false);
        $person = $this->person([self::manage(), ...array_map(static fn (string $action): string => DataPermissions::name('anmeldungen', $action), ['view', 'update'])], 'Sekretariat');
        RowRestriction::query()->create(['role_id' => $person->roles()->firstOrFail()->id, 'custom_table_id' => $this->rulesTable()->id,
            'view_filter' => app(RowFilterAnalyzer::class)->compile("status = 'neu'", $this->rulesTable())]);
        $anna = $this->writer()->create($this->rulesTable(), ['name' => 'Anna', 'kurs' => $this->course, 'status' => 'neu']);
        $ben = $this->writer()->create($this->rulesTable(), ['name' => 'Ben', 'kurs' => $this->course, 'status' => 'bestaetigt']);
        $this->actingAs($person);

        $lines = app(RuleTrial::class)->run($definition, $document, $person, 'updated', $anna->id, ['bemerkung' => 'x']);
        $this->assertStringContainsString('Nein.', implode("\n", array_column($lines, 'text')));

        try {
            app(RuleTrial::class)->run($definition, $document, $person, 'updated', $ben->id, ['bemerkung' => 'x']);
            $this->fail('Ben ist für die Person nicht sichtbar.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('commands.record_not_found', $e->errorCode);
        }

        Livewire::test(EditRule::class, ['record' => $definition->uuid])
            ->callAction('trial', ['event' => 'updated', 'record' => $ben->id, 'changes' => [['field' => 'bemerkung', 'value' => 'x']]])
            ->assertNotNotified(__('rules.ui.trial.result'));
        $this->assertNull(DynamicRecord::forTable($this->rulesTable())->newQuery()->withoutRowAccess()->find($ben->id)?->bemerkung);
    }
}
