<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Ai\AiPurpose;
use App\DynamicData\Assistant\FormulaAssistant;
use App\DynamicData\Assistant\FormulaSuggestion;
use App\DynamicData\Formula\FormulaContext;
use App\DynamicData\Formula\FormulaContextKind;
use App\DynamicData\Formula\FormulaGuide;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Filament\Pages\DynamicDataPage;
use App\Filament\Resources\Rules\Schemas\RuleFormulaContexts;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\Role;
use App\Models\User;
use App\Reports\Assistant\AssistantClient;
use App\Reports\Assistant\AssistantReply;
use App\Settings\AppSettings;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Fakes\FakeAssistantClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * KI-Hilfe im Formeleditor (B-267, ARCHITECTURE Nr. 85) mit Modell-Attrappe: Anleitung aus dem Formelkontext auf
 * Datenstufe 0, Vorschlag nur nach bestandener Prüfung mit einer Korrekturrunde, Erklären, Recht, Hauptschalter,
 * Tageslimit und die Zeile im Dialog des Editors.
 */
class FormulaAssistantTest extends DynamicDataTestCase
{
    private FakeAssistantClient $fake;

    private CustomTable $enrolments;

    private App $target;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->actingAs($this->superAdmin());
        $this->target = App::query()->create(['key' => 'kurse', 'name' => ['de' => 'Kurse'], 'is_active' => true]);
        $this->enrolments = $this->service()->createTable(['name' => 'anmeldungen', 'label' => 'Anmeldungen', 'app_id' => $this->target->id], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string', 'is_required' => true],
            ['name' => 'tarif', 'label' => 'Tarif', 'type' => 'decimal', 'description' => 'Preis je Semester in Franken', 'options' => ['precision' => 10, 'scale' => 2]],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['options' => [['value' => 'offen', 'label' => 'Offen'], ['value' => 'best', 'label' => 'Bestätigt']]]],
        ]);

        config(['ai.provider' => 'anthropic', 'ai.daily_limit' => 50]);
        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = true;
        $settings->ai_send_choices = false;
        $settings->save();

        $this->fake = new FakeAssistantClient;
        $this->app->instance(AssistantClient::class, $this->fake);
    }

    public function test_the_guide_follows_the_context_and_stays_at_data_level_zero(): void
    {
        $context = $this->context();
        $guide = FormulaGuide::for($context, false);

        $this->assertStringContainsString('a condition that selects records', $guide);
        $this->assertStringContainsString('- isblank(field) – the field is empty', $guide);
        $this->assertStringContainsString('`tarif` – Tarif (tarif) [Dezimalzahl] – Preis je Semester in Franken', $guide);
        // Funktionen nur aus der Matrix der Stelle: changed() gibt es in der Auswahl nicht.
        $this->assertStringNotContainsString('changed(', $guide);
        // Gespeicherte Werte eines Auswahlfelds nur mit der Einstellung.
        $this->assertStringNotContainsString("'offen'", $guide);
        $this->assertStringContainsString("stored values: 'offen', 'best'", FormulaGuide::for($context, true));
    }

    public function test_the_guide_writes_reports_and_row_restrictions_in_their_own_notation(): void
    {
        $report = FormulaGuide::for(new FormulaContext(FormulaContextKind::ReportCalc, 'Kennzahl', [['label' => 'Werte', 'items' => [['label' => 'Summe Betrag', 'insert' => '[Summe Betrag]']]]], static fn (): array => ['state' => 'ok', 'message' => '']), false);
        $this->assertStringContainsString('label in square brackets', $report);
        $this->assertStringContainsString('`[Summe Betrag]`', $report);
        $this->assertStringContainsString('the result is a number.', $report);
        $this->assertStringNotContainsString('days_between', $report);

        $row = FormulaGuide::for(new FormulaContext(FormulaContextKind::RowAccess, 'Zeilenrecht', [], static fn (): array => ['state' => 'ok', 'message' => '']), false);
        $this->assertStringContainsString('row restriction of a role', $row);
        $this->assertStringContainsString('- master(relation)', $row);
        $this->assertStringNotContainsString('round(', $row);
        $this->assertStringContainsString('there are no fields at this place', $row);
    }

    public function test_a_suggestion_passes_the_check_of_the_place_after_one_correction(): void
    {
        app(RecordWriter::class)->create($this->enrolments, ['name' => 'Anna Geheim', 'tarif' => '123.45', 'status' => 'offen'], WriteOptions::seed());
        $this->fake
            ->push(['kind' => 'formula', 'formula' => 'tarif >', 'explanation' => 'x', 'question' => ''])
            ->push(['kind' => 'formula', 'formula' => "tarif > 100 and\n status = 'offen'", 'explanation' => 'Wählt offene Anmeldungen mit einem Tarif über 100.', 'question' => '']);

        $result = app(FormulaAssistant::class)->suggest(auth()->user(), $this->context(), 'offene Anmeldungen über 100 Franken', 'tarif > 50');

        $this->assertSame(FormulaSuggestion::FORMULA, $result->status);
        $this->assertSame("tarif > 100 and status = 'offen'", $result->formula);
        $this->assertSame('Wählt offene Anmeldungen mit einem Tarif über 100.', $result->text);
        $this->assertCount(2, $this->fake->requests);
        $this->assertSame([AiPurpose::Formulas], $this->fake->purposes);
        // Die Korrekturrunde nennt die Meldung der Prüfung.
        $this->assertStringContainsString('The proposal is not valid', (string) end($this->fake->requests[1]['messages'])['content']);

        // An das Modell gehen Anleitung, bisherige Formel, Beschreibung und Sprache mit Anrede – kein Datensatz.
        $sent = $this->fake->sentText();
        $this->assertStringContainsString('Current formula: tarif > 50', $sent);
        $this->assertStringContainsString('Request: offene Anmeldungen über 100 Franken', $sent);
        $this->assertStringContainsString('Language of the user: German', $sent);
        $this->assertStringContainsString('Preis je Semester in Franken', $sent);
        $this->assertStringNotContainsString('Anna Geheim', $sent);
        $this->assertStringNotContainsString('123.45', $sent);

        $log = Activity::query()->where('event', 'assistant')->where('log_name', 'formulas')->sole();
        $this->assertSame(['offene Anmeldungen über 100 Franken', 'formula', 'fake-model'], [$log->attribute_changes['attributes']['anfrage'], $log->attribute_changes['attributes']['ergebnis'], $log->attribute_changes['attributes']['modell']]);
    }

    public function test_a_formula_that_still_fails_is_not_shown_and_a_question_comes_back_as_text(): void
    {
        $this->fake
            ->push(['kind' => 'formula', 'formula' => 'gibtsnicht > 1', 'explanation' => 'x', 'question' => ''])
            ->push(['kind' => 'formula', 'formula' => 'gibtsnicht > 2', 'explanation' => 'x', 'question' => ''])
            ->push(['kind' => 'question', 'formula' => '', 'explanation' => '', 'question' => 'Ein Feld für das Alter gibt es hier nicht.'])
            ->push(new AssistantReply(null, 'refusal'));
        $assistant = app(FormulaAssistant::class);

        $invalid = $assistant->suggest(auth()->user(), $this->context(), 'irgendwas');
        $this->assertSame(FormulaSuggestion::ERROR, $invalid->status);
        $this->assertNull($invalid->formula);
        $this->assertStringContainsString('keine gültige Formel', $invalid->text);

        $question = $assistant->suggest(auth()->user(), $this->context(), 'älter als 18');
        $this->assertSame([FormulaSuggestion::QUESTION, 'Ein Feld für das Alter gibt es hier nicht.', null], [$question->status, $question->text, $question->formula]);

        $this->assertSame(FormulaSuggestion::ERROR, $assistant->suggest(auth()->user(), $this->context(), 'nochmal')->status);
    }

    public function test_explaining_sends_the_formula_and_the_error_of_the_check(): void
    {
        $this->fake->push(['explanation' => 'Die Formel ist unvollständig: Nach dem Vergleich fehlt ein Wert.']);

        $result = app(FormulaAssistant::class)->explain(auth()->user(), $this->context(), 'tarif >');

        $this->assertSame([FormulaSuggestion::EXPLANATION, 'tarif >'], [$result->status, $result->formula]);
        $request = (string) $this->fake->requests[0]['messages'][0]['content'];
        $this->assertStringContainsString('Formula: tarif >', $request);
        $this->assertStringContainsString("SAFT's check reports:", $request);
    }

    public function test_it_needs_the_permission_in_the_app_the_switch_the_provider_and_the_daily_limit(): void
    {
        $assistant = app(FormulaAssistant::class);
        $with = $this->person(['assistant.formulas'], 'mit_ki');
        $without = $this->person(['assistant.data'], 'ohne_ki');

        $this->assertTrue($assistant->availableFor($with, $this->context()));
        $this->assertFalse($assistant->availableFor($without, $this->context()));
        $this->assertFalse($assistant->availableFor(null, $this->context()));

        // Das Recht gilt in der App der Stelle, nicht in einer anderen.
        $other = App::query()->create(['key' => 'andere', 'name' => ['de' => 'Andere'], 'is_active' => true]);
        $elsewhere = new FormulaContext(FormulaContextKind::Selection, 'x', [], static fn (): array => ['state' => 'ok', 'message' => ''], appId: $other->id);
        $this->assertFalse($assistant->availableFor($with, $elsewhere));

        try {
            $assistant->suggest($without, $this->context(), 'offene');
            $this->fail('Ohne Recht keine Anfrage.');
        } catch (BusinessRuleException) {
            $this->assertSame([], $this->fake->requests);
        }

        config(['ai.daily_limit' => 0]);

        try {
            $assistant->explain($with, $this->context(), 'tarif > 1');
            $this->fail('Ohne Tageslimit keine Anfrage.');
        } catch (BusinessRuleException $e) {
            $this->assertSame(__('assistant.errors.blocked'), $e->getMessage());
        }

        config(['ai.daily_limit' => 50]);
        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = false;
        $settings->save();
        $this->assertFalse($assistant->availableFor($with, $this->context()));

        $settings->ai_assistant_enabled = true;
        $settings->save();
        config(['ai.provider' => null]);
        $this->assertFalse(app(FormulaAssistant::class)->availableFor($with, $this->context()));
    }

    public function test_the_editor_dialog_suggests_explains_and_restores_the_previous_formula(): void
    {
        $id = app(RecordWriter::class)->create($this->enrolments, ['name' => 'Anna', 'tarif' => '100.00'], WriteOptions::seed())->getKey();
        $bulk = TestAction::make('bulkEdit')->table()->bulk();
        $editor = TestAction::make('formulaEditor')->schemaComponent('changes.tarif.formula', schema: 'mountedActionSchema0');
        $suggest = TestAction::make('formulaSuggest')->schemaComponent('ai_prompt', schema: 'mountedActionSchema1');
        $explain = TestAction::make('formulaExplain')->schemaComponent('formulaAi', schema: 'mountedActionSchema1');
        $restore = TestAction::make('formulaRestore')->schemaComponent('formulaAi', schema: 'mountedActionSchema1');

        $this->fake
            ->push(['kind' => 'formula', 'formula' => 'round(tarif * 1.05, 2)', 'explanation' => 'Erhöht den Tarif um 5 Prozent und rundet auf Rappen.', 'question' => ''])
            ->push(['kind' => 'question', 'formula' => '', 'explanation' => '', 'question' => 'Welches Feld meinen Sie mit „Rabatt“?'])
            ->push(['explanation' => 'Der bisherige Tarif wird verdoppelt.']);

        Livewire::test(DynamicDataPage::class, ['table' => 'anmeldungen'])
            ->selectTableRecords([$id])
            ->mountAction($bulk)
            ->fillForm(['changes' => ['tarif' => ['on' => true, 'op' => 'formula', 'formula' => 'tarif * 2']]])
            ->mountAction($editor)
            ->assertMountedActionModalSee('Beschreiben Sie, was die Formel tun soll')
            ->assertMountedActionModalDontSeeHtml('data-formula-ai=')
            ->fillForm(['ai_prompt' => 'Tarif um 5 Prozent erhöhen'])
            ->callAction($suggest)
            ->assertSchemaStateSet(['formula' => 'round(tarif * 1.05, 2)', 'ai_prompt' => null], 'mountedActionSchema1')
            ->assertMountedActionModalSeeHtml('data-formula-ai="formula"')
            ->assertMountedActionModalSee('Erhöht den Tarif um 5 Prozent und rundet auf Rappen.')
            ->assertMountedActionModalSee("Beispiel, Datensatz {$id}: 100,00 → 105,00")
            // Eine Rückfrage lässt die Formel stehen.
            ->fillForm(['ai_prompt' => 'Rabatt abziehen'])
            ->callAction($suggest)
            ->assertSchemaStateSet(['formula' => 'round(tarif * 1.05, 2)'], 'mountedActionSchema1')
            ->assertMountedActionModalSeeHtml('data-formula-ai="question"')
            ->assertMountedActionModalSee('Welches Feld meinen Sie mit „Rabatt“?')
            ->callAction($restore)
            ->assertSchemaStateSet(['formula' => 'tarif * 2'], 'mountedActionSchema1')
            ->assertMountedActionModalDontSee('Erhöht den Tarif um 5 Prozent')
            ->callAction($explain)
            ->assertMountedActionModalSeeHtml('data-formula-ai="explanation"')
            ->assertMountedActionModalSee('Der bisherige Tarif wird verdoppelt.')
            // Von Hand geändert: Die Erklärung gehört nicht mehr zur Formel.
            ->fillForm(['formula' => 'tarif * 3'])
            ->assertMountedActionModalDontSee('Der bisherige Tarif wird verdoppelt.')
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertSchemaStateSet(['changes.tarif.formula' => 'tarif * 3'], 'mountedActionSchema0');
    }

    public function test_the_editor_dialog_has_no_ai_line_without_the_permission_or_the_ai(): void
    {
        $id = app(RecordWriter::class)->create($this->enrolments, ['name' => 'Anna', 'tarif' => '100.00'], WriteOptions::seed())->getKey();
        $bulk = TestAction::make('bulkEdit')->table()->bulk();
        $editor = TestAction::make('formulaEditor')->schemaComponent('changes.tarif.formula', schema: 'mountedActionSchema0');
        $open = fn () => Livewire::test(DynamicDataPage::class, ['table' => 'anmeldungen'])
            ->selectTableRecords([$id])
            ->mountAction($bulk)
            ->fillForm(['changes' => ['tarif' => ['on' => true, 'op' => 'formula', 'formula' => 'tarif']]])
            ->mountAction($editor)
            ->assertMountedActionModalSee('Formel bearbeiten');

        $this->actingAs($this->person(['data.anmeldungen.view', 'data.anmeldungen.update'], 'ohne_ki'));
        $open()->assertMountedActionModalDontSee('Beschreiben Sie, was die Formel tun soll')->assertMountedActionModalDontSee('Formel erklären');

        $this->actingAs($this->person(['data.anmeldungen.view', 'data.anmeldungen.update', 'assistant.formulas'], 'mit_ki'));
        $open()->assertMountedActionModalSee('Beschreiben Sie, was die Formel tun soll')->assertMountedActionModalSee('Formel erklären');

        config(['ai.provider' => null]);
        $open()->assertMountedActionModalDontSee('Beschreiben Sie, was die Formel tun soll');
    }

    private function context(): FormulaContext
    {
        return RuleFormulaContexts::where($this->enrolments->fresh('fields'));
    }

    /** @param  list<string>  $permissions */
    private function person(array $permissions, string $role): User
    {
        $role = Role::query()->create(['name' => $role, 'guard_name' => 'web', 'app_id' => $this->target->id]);
        $role->givePermissionTo($permissions);
        $user = User::factory()->create(['current_app_id' => $this->target->id]);
        $user->assignRole($role);

        return $user;
    }
}
