<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Ai\Agent\AgentClient;
use App\Ai\Agent\DataAssistant;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\Files\RecordFiles;
use App\DynamicData\Write\RecordWriter;
use App\Filament\Pages\DynamicDataPage;
use App\Livewire\AssistantChat;
use App\Models\App;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Settings\AppSettings;
use App\Work\WorkRunner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Livewire\Livewire;
use Tests\Fakes\FakeAgentClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Referenzanfragen an „Assistent · Daten“ (B-051 A1b, AI_AGENTS.md §13.4): Das Modell (Attrappe) prüft die Bedingung,
 * zählt über record_count und setzt die Karte ein. Geprüft wird, was SAFT daraus macht: Werkzeugergebnisse in der
 * Modell-Sicht (Schwelle bei personenbezogenen Tabellen, auch über die Bedingung, Nr. 62) und die Karte für die Person mit genauer Zahl und
 * Sprunglink ?where= (Nr. 53).
 */
class DataAssistantReferenceTest extends DynamicDataTestCase
{
    private FakeAgentClient $fake;

    private App $testApp;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['ai.provider' => 'anthropic', 'ai.daily_limit' => 50]);
        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = true;
        $settings->ai_personal_threshold = 5;
        $settings->save();
        $this->fake = new FakeAgentClient;
        $this->app->instance(AgentClient::class, $this->fake);
        app()->setLocale('de');
        $this->testApp = self::ensureTestApp();

        $this->service()->createTable(['app_id' => $this->testApp->id, 'name' => 'rechnungen', 'label' => 'Rechnungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['options' => [['value' => 'offen'], ['value' => 'bezahlt']]]],
            ['name' => 'datum', 'label' => 'Datum', 'type' => 'date'],
            ['name' => 'pdf', 'label' => 'PDF', 'type' => 'file', 'options' => ['kinds' => ['pdf'], 'max_files' => 1]],
        ]);
        $this->service()->createTable(['app_id' => $this->testApp->id, 'name' => 'schueler', 'label' => 'Schüler', 'personal' => true], [
            ['name' => 'nachname', 'label' => 'Nachname', 'type' => 'string'],
            ['name' => 'eintritt', 'label' => 'Eintritt', 'type' => 'date'],
        ]);
        $this->service()->createTable(['app_id' => $this->testApp->id, 'name' => 'anmeldungen', 'label' => 'Anmeldungen'], [
            ['name' => 'schueler_id', 'label' => 'Schüler', 'type' => 'relation', 'options' => ['table' => 'schueler', 'display_field' => 'nachname']],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['options' => [['value' => 'aktiv'], ['value' => 'beendet']]]],
        ]);

        $this->actingAs($this->superAdmin());
        $writer = app(RecordWriter::class);

        foreach ([['R-1', 'offen', now()->subDays(45)], ['R-2', 'offen', now()->subDays(5)], ['R-3', 'bezahlt', now()->subDays(60)]] as [$nummer, $status, $datum]) {
            $writer->create($this->table('rechnungen'), ['nummer' => $nummer, 'status' => $status, 'datum' => $datum->toDateString()]);
        }

        $table = $this->table('rechnungen');
        $file = app(RecordFiles::class)->store($table, $table->fields->firstWhere('name', 'pdf'), UploadedFile::fake()->create('r-3.pdf', 1, 'application/pdf'));
        $writer->update(DynamicRecord::forTable($table)->newQuery()->where('nummer', 'R-3')->firstOrFail(), ['pdf' => [$file->toReference()]]);

        foreach (['Meier' => ['aktiv'], 'Huber' => ['beendet'], 'Keller' => [], 'Frei' => ['aktiv', 'beendet']] as $name => $states) {
            $id = $writer->create($this->table('schueler'), ['nachname' => $name, 'eintritt' => now()->subYear()->toDateString()])->id;

            foreach ($states as $status) {
                $writer->create($this->table('anmeldungen'), ['schueler_id' => $id, 'status' => $status]);
            }
        }
    }

    private function table(string $name): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName($name);
    }

    private function person(): User
    {
        $role = Role::query()->create(['name' => 'sekretariat', 'guard_name' => 'web', 'app_id' => $this->testApp->id]);
        $role->givePermissionTo(['assistant.data', 'data.rechnungen.view', 'data.schueler.view', 'data.anmeldungen.view']);
        $user = User::factory()->create(['current_app_id' => $this->testApp->id]);
        $user->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    /**
     * Eine Referenzanfrage: validate, record_count, Antwort mit Karte. Liefert die Sitzung und die beiden
     * Werkzeugergebnisse in der Modell-Sicht.
     *
     * @return array{0: AssistantSession, 1: array<string, mixed>, 2: array<string, mixed>}
     */
    private function reference(User $user, string $question, string $table, string $where, string $answer): array
    {
        $this->fake->reset();
        $this->fake->tool('validate', ['kind' => 'selection', 'table' => $table, 'text' => $where])
            ->tool('record_count', ['table' => $table, 'where' => $where])
            ->text($answer);

        $session = app(DataAssistant::class)->ask($user, null, $question);
        $item = WorkItem::query()->findOrFail($session->work_item_id);

        while ($item->isOpen()) {
            $item = app(WorkRunner::class)->advance($item, 60);
        }

        $validated = $this->fake->results(1)[0];
        $counted = $this->fake->results(2)[0];
        $this->assertFalse($validated['error'], $validated['content']);
        $this->assertFalse($counted['error'], $counted['content']);

        return [$session->refresh(), json_decode($validated['content'], true), json_decode($counted['content'], true)];
    }

    public function test_which_invoices_have_no_pdf(): void
    {
        $user = $this->person();
        [$session, , $count] = $this->reference($user, 'Welche Rechnungen haben kein PDF?', 'rechnungen', 'isblank(pdf)',
            "2 Rechnungen haben kein PDF.\n\n[[card:c1]]\n\n[[card:c7]]");

        $this->assertSame(['card' => 'c1', 'table' => 'rechnungen', 'reads' => [], 'count' => 2, 'at_most' => 2, 'exact' => true, 'class' => 'translatable', 'notes' => []], $count);

        Livewire::test(AssistantChat::class)->call('open', $session->id)
            ->assertSeeHtml('data-assistant-card="c1"')
            ->assertDontSeeHtml('data-assistant-card="c7"')
            ->assertSeeHtml('href="'.e(DynamicDataPage::urlFor('rechnungen', where: 'isblank(pdf)')).'"')
            ->assertSee(__('assistant_chat.cards.open'));
    }

    public function test_students_without_an_active_enrolment_are_fewer_than_the_threshold_for_the_model(): void
    {
        $user = $this->person();
        [$session, , $count] = $this->reference($user, 'Schüler ohne aktive Anmeldung', 'schueler', "notexists(anmeldungen, status = 'aktiv')",
            "Weniger als 5 Schüler haben keine aktive Anmeldung.\n\n[[card:c1]]");

        // Personenbezogene Tabelle: das Modell sieht „weniger als 5“, die Person auf der Karte die genaue Zahl.
        $this->assertSame('fewer than 5', $count['count']);
        $this->assertSame('fewer than 5', $count['at_most']);

        Livewire::test(AssistantChat::class)->call('open', $session->id)
            ->assertSeeHtml('data-assistant-card-number>2<')
            ->assertSeeHtml(e(DynamicDataPage::urlFor('schueler', where: "notexists(anmeldungen, status = 'aktiv')")));
    }

    public function test_a_condition_on_a_personal_table_rounds_the_count_of_another_table(): void
    {
        $user = $this->person();
        [, , $count] = $this->reference($user, 'Wie viele Anmeldungen hat Meier?', 'anmeldungen', "schueler_id.nachname = 'Meier'",
            "Weniger als 5.\n\n[[card:c1]]");

        // Die Anzahl der Anmeldungen einer Person verrät so viel wie eine Anzahl von Schülern.
        $this->assertSame(['schueler'], $count['reads']);
        $this->assertSame('fewer than 5', $count['count']);

        // Ebenso im Nachfilter (PHP) über ein Feld des Haupt-Datensatzes.
        [, , $count] = $this->reference($user, 'Anmeldungen von Schülern, die seit über 100 Tagen dabei sind', 'anmeldungen',
            'days_between(schueler_id.eintritt, today()) > 100', "Weniger als 5.\n\n[[card:c1]]");
        $this->assertSame(['schueler'], $count['reads']);
        $this->assertSame('php', $count['class']);
        $this->assertSame('fewer than 5', $count['count']);
    }

    public function test_how_much_was_spent_on_goods_in_2026_in_total(): void
    {
        $this->service()->createTable(['app_id' => $this->testApp->id, 'name' => 'buchungen', 'label' => 'Buchungen'], [
            ['name' => 'kategorie', 'label' => 'Kategorie', 'type' => 'select', 'options' => ['options' => [['value' => 'wareneinkauf'], ['value' => 'miete']]]],
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'decimal', 'options' => ['precision' => 12, 'scale' => 2]],
            ['name' => 'datum', 'label' => 'Datum', 'type' => 'date'],
        ]);

        foreach ([['wareneinkauf', '45.00', '2026-01-15'], ['wareneinkauf', '260.00', '2026-02-03'], ['wareneinkauf', '150.00', '2026-04-20'], ['wareneinkauf', '180.00', '2026-07-01'], ['wareneinkauf', '180.00', '2026-11-30'], ['wareneinkauf', '99.00', '2025-12-31'], ['miete', '1200.00', '2026-03-01']] as [$kategorie, $betrag, $datum]) {
            app(RecordWriter::class)->create($this->table('buchungen'), ['kategorie' => $kategorie, 'betrag' => $betrag, 'datum' => $datum]);
        }

        $user = $this->person();
        $user->roles()->firstOrFail()->givePermissionTo('data.buchungen.view');
        $where = "kategorie = 'wareneinkauf' and datum >= '2026-01-01' and datum <= '2026-12-31'";

        $this->fake->reset();
        $this->fake->tool('validate', ['kind' => 'selection', 'table' => 'buchungen', 'text' => $where])
            ->tool('record_statistics', ['table' => 'buchungen', 'fields' => ['betrag'], 'where' => $where])
            ->text("Die Ausgaben für Wareneinkäufe 2026 betragen insgesamt 815.00 CHF.\n\n[[card:c1]]");

        $session = app(DataAssistant::class)->ask($user, null, 'Wie hoch waren die Ausgaben für Wareneinkäufe in 2026 insgesamt?');
        $item = WorkItem::query()->findOrFail($session->work_item_id);

        while ($item->isOpen()) {
            $item = app(WorkRunner::class)->advance($item, 60);
        }

        $result = $this->fake->results(2)[0];
        $this->assertFalse($result['error'], $result['content']);
        $statistics = json_decode($result['content'], true);

        // Keine personenbezogene Tabelle: Summe und Durchschnitt gehen als Stufe 1 an das Modell.
        $this->assertSame('c1', $statistics['card']);
        $this->assertSame(5, $statistics['count']);
        $this->assertEquals(['filled' => 5, 'distinct' => 4, 'min' => 45, 'max' => 260, 'sum' => 815, 'avg' => 163], $statistics['fields']['betrag']);

        Livewire::test(AssistantChat::class)->call('open', $session->refresh()->id)
            ->assertSeeHtml('data-assistant-card-number>5<')
            ->assertSee(__('assistant_chat.cards.sum', ['field' => 'Betrag']))
            ->assertSee(Number::format(815, precision: 2, locale: 'de'))
            ->assertSee(Number::format(163, precision: 2, locale: 'de'))
            ->assertSeeHtml(e(DynamicDataPage::urlFor('buchungen', where: $where)));
    }

    public function test_sum_and_average_of_a_personal_table_are_only_on_the_card(): void
    {
        $this->service()->createTable(['app_id' => $this->testApp->id, 'name' => 'beitraege', 'label' => 'Beiträge', 'personal' => true], [
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'integer'],
        ]);

        foreach (range(1, 6) as $betrag) {
            app(RecordWriter::class)->create($this->table('beitraege'), ['betrag' => $betrag * 100]);
        }

        $user = $this->person();
        $user->roles()->firstOrFail()->givePermissionTo('data.beitraege.view');

        $this->fake->reset();
        $this->fake->tool('record_statistics', ['table' => 'beitraege', 'fields' => ['betrag'], 'where' => ''])->text('[[card:c1]]');
        $session = app(DataAssistant::class)->ask($user, null, 'Wie hoch sind die Beiträge insgesamt?');
        $item = WorkItem::query()->findOrFail($session->work_item_id);

        while ($item->isOpen()) {
            $item = app(WorkRunner::class)->advance($item, 60);
        }

        // Über der Schwelle: Anzahlen genau, Feldwerte (auch Summe und Durchschnitt) Stufe 3 (Nr. 62).
        $statistics = json_decode($this->fake->results(1)[0]['content'], true);
        $this->assertSame(['filled' => 6, 'distinct' => 6], $statistics['fields']['betrag']);

        Livewire::test(AssistantChat::class)->call('open', $session->refresh()->id)
            ->assertSee(Number::format(2100, precision: 0, locale: 'de'))
            ->assertSee(Number::format(350, precision: 2, locale: 'de'));
    }

    public function test_how_many_open_invoices_are_older_than_30_days(): void
    {
        $user = $this->person();
        [, , $count] = $this->reference($user, 'Wie viele offene Rechnungen sind älter als 30 Tage?', 'rechnungen',
            "status = 'offen' and datum < add_days(today(), -30)", "Eine.\n\n[[card:c1]]");

        $this->assertSame(1, $count['count']);
        $this->assertSame('translatable', $count['class']);
    }

    public function test_a_card_without_the_right_to_the_table_has_no_link_and_conditions_in_php_have_none_either(): void
    {
        $user = $this->person();
        [$session] = $this->reference($user, 'Rechnungen mit Datum in den letzten Tagen', 'rechnungen', 'days_between(datum, today()) < 10',
            "Eine.\n\n[[card:c1]]");

        Livewire::test(AssistantChat::class)->call('open', $session->id)->assertSeeHtml('data-assistant-card-nolink');

        // Eine Karte mit übersetzbarer Auswahl verliert den Link, wenn die Person die Tabelle nicht mehr sehen darf.
        [$allowed] = $this->reference($user, 'Welche Rechnungen haben kein PDF?', 'rechnungen', 'isblank(pdf)', "Zwei.\n\n[[card:c1]]");
        Livewire::test(AssistantChat::class)->call('open', $allowed->id)->assertSeeHtml('data-assistant-card-link');

        $user->roles()->firstOrFail()->revokePermissionTo('data.rechnungen.view');
        $this->actingAs($user->fresh());
        Livewire::test(AssistantChat::class)->call('open', $allowed->id)->assertSeeHtml('data-assistant-card-nolink')->assertDontSeeHtml('data-assistant-card-link');
    }
}
