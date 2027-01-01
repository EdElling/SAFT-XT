<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Ai\Agent\AgentClient;
use App\Ai\Agent\DataAssistant;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\Write\RecordWriter;
use App\Livewire\AssistantChat;
use App\Models\App;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessInstance;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\ProcessService;
use App\Settings\AppSettings;
use App\Work\WorkRunner;
use App\Work\WorkService;
use Livewire\Livewire;
use Tests\Fakes\FakeAgentClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Referenzanfragen „Lauf vorschlagen“ (B-051 P6a.1a, AI_AGENTS.md §13.5, PROCESSES.md §11 und Frage 32): Das Modell
 * (Attrappe) baut den Entwurf in Schritten, prüft ihn mit Probelauf und schlägt ihn vor; geprüft wird, was SAFT daraus
 * macht: Prüfergebnisse mit Pfad und Code, Zahlen mit Schwelle, Fehler ohne Werte, der Vorschlag als Instanz der Sitzung
 * mit Karte, Zustand und Anhalten über die Kennung der Karte, Stufe B mit `after`.
 */
class DataAssistantRunTest extends DynamicDataTestCase
{
    private FakeAgentClient $fake;

    private App $testApp;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.provider' => 'anthropic', 'ai.daily_limit' => 50, 'ai.agent.max_model_calls' => 12]);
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
            ['name' => 'mahnstufe', 'label' => 'Mahnstufe', 'type' => 'integer'],
        ]);
        $this->service()->createTable(['app_id' => $this->testApp->id, 'name' => 'schueler', 'label' => 'Schüler', 'personal' => true], [
            ['name' => 'nachname', 'label' => 'Nachname', 'type' => 'string'],
            ['name' => 'aktiv', 'label' => 'Aktiv', 'type' => 'boolean'],
        ]);

        $this->actingAs($this->superAdmin());
        $writer = app(RecordWriter::class);

        foreach ([['R-1', 'offen', 0], ['R-2', 'offen', 2], ['R-3', 'bezahlt', 0]] as [$nummer, $status, $stufe]) {
            $writer->create($this->table('rechnungen'), ['nummer' => $nummer, 'status' => $status, 'mahnstufe' => $stufe]);
        }

        foreach (['Meier', 'Huber'] as $name) {
            $writer->create($this->table('schueler'), ['nachname' => $name, 'aktiv' => true]);
        }
    }

    public function test_the_assistant_builds_checks_and_proposes_a_run_that_waits_for_approval(): void
    {
        $user = $this->person();
        $this->fake
            ->tool('draft_select', ['name' => 'Mahnen', 'table' => 'rechnungen', 'where' => "status = 'offen'"])
            ->tool('draft_step', ['action' => 'add', 'id' => 'mahnen', 'block' => ['block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'mahnstueffe + 1']]])
            ->tool('draft_step', ['action' => 'replace', 'id' => 'mahnen', 'block' => ['block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'coalesce(mahnstufe, 0) + 1']]])
            ->tool('draft_check')
            ->tool('propose_process')
            ->text("Ich schlage einen Lauf vor, der 2 offene Rechnungen mahnt.\n\n[[card:c2]]");

        $session = $this->ask($user, 'Mahne alle offenen Rechnungen');

        // draft_select: Anzahl mit Karte.
        $selected = $this->toolResult(1);
        $this->assertSame(['c1', 2], [$selected['card'], $selected['count']['count']]);
        // Ohne Schritte je Treffer ist der Entwurf noch unvollständig; das sagt der Code an der Stelle.
        $this->assertSame([['steps[1].do', 'processes.steps']], array_map(static fn (array $e): array => [$e['path'], $e['code']], $selected['errors']));

        // Ein unbekanntes Feld geht mit Pfad und Code zurück, die Korrektur ist gültig.
        $wrong = $this->toolResult(2);
        $this->assertFalse($wrong['valid']);
        $this->assertSame('steps[1].do[0].values.mahnstufe', $wrong['errors'][0]['path']);
        $this->assertTrue($this->toolResult(3)['valid']);

        // draft_check: Probelauf ohne Wirkung.
        $checked = $this->toolResult(4);
        $this->assertSame([2, 2, 2, 0], [$checked['hits'], $checked['trial']['tried'], $checked['trial']['ok'], $checked['trial']['failed']]);
        $this->assertSame([0, 2], [$this->level('R-1'), $this->level('R-2')]);

        // propose_process: Instanz der Sitzung im Zustand „vorgeschlagen“ mit Karte c2.
        $proposed = $this->toolResult(5);
        $this->assertSame([true, 'proposed', 'c2', 2, 24], [$proposed['proposed'], $proposed['status'], $proposed['card'], $proposed['hits'], $proposed['approve_within_hours']]);
        $instance = ProcessInstance::query()->where('assistant_session_id', $session->id)->sole();
        $this->assertSame([ProcessInstance::PROPOSED, ProcessInstance::ASSISTANT, $user->id], [$instance->status, $instance->origin, $instance->user_id]);
        $this->assertSame([0, 2], [$this->level('R-1'), $this->level('R-2')]);

        Livewire::test(AssistantChat::class)->call('open', $session->id)
            ->assertSeeHtml('data-assistant-card="c2"')
            ->assertSeeHtml('data-assistant-card-status="proposed"')
            ->assertSee(__('assistant_chat.cards.review'))
            ->assertSee('Mahnen');
    }

    /**
     * Referenzanfrage „Warte bis nächste Woche, frag mich dann und lösche die bezahlten Rechnungen“ (B-051 P6a.2a): ein
     * Prozess mit Warten, Schritt für die Person und Haltepunkt; der Haltepunkt ist Pflicht und kommt als Code zurück.
     */
    public function test_the_assistant_builds_a_process_that_waits_and_asks_the_person_before_deleting(): void
    {
        $user = $this->person(['data.rechnungen.view', 'data.rechnungen.update', 'data.rechnungen.delete']);
        $delete = ['block' => 'command', 'command' => 'record.update_where', 'table' => 'rechnungen', 'where' => "status = 'bezahlt'", 'values' => ['mahnstufe' => '0']];
        $this->fake
            ->tool('draft_process', ['name' => 'Bezahlte zurücksetzen', 'description' => 'Wartet eine Woche und setzt nach Rückfrage die Mahnstufe bezahlter Rechnungen zurück.'])
            ->tool('draft_step', ['action' => 'add', 'id' => 'warten', 'block' => ['block' => 'wait', 'for' => ['days' => 7]]])
            ->tool('draft_step', ['action' => 'add', 'id' => 'zuruecksetzen', 'block' => $delete])
            ->tool('draft_step', ['action' => 'add', 'id' => 'frage', 'before' => 'zuruecksetzen', 'block' => ['block' => 'human', 'kind' => 'approve', 'to' => ['starter' => true], 'title' => 'Zurücksetzen?', 'as' => 'ok', 'timeout' => ['days' => 3], 'on_timeout' => [['id' => 'ende', 'block' => 'end']]]])
            ->tool('draft_step', ['action' => 'remove', 'id' => 'zuruecksetzen'])
            ->tool('draft_step', ['action' => 'add', 'id' => 'pruefen', 'block' => ['block' => 'if', 'condition' => '@ok.approved', 'then' => [['id' => 'zuruecksetzen', ...$delete]]]])
            ->tool('draft_check')
            ->tool('propose_process')
            ->text("Ich schlage einen Prozess vor.\n\n[[card:c1]]");

        $session = $this->ask($user, 'Warte eine Woche, frag mich dann und setze die Mahnstufe der bezahlten Rechnungen zurück');

        $started = $this->toolResult(1);
        $this->assertSame([true, []], [$started['valid'], $started['errors']]);
        $this->assertContains('human', $started['blocks']);
        // Aufgaben zu einem bestimmten Datensatz nennen ihn mit "record" (B-298/E1).
        $this->assertStringContainsString('so that "My tasks" links to it', implode("\n", array_column($this->fake->calls[0]['system'], 'text')));

        // Heikel nach einem Wartepunkt ohne Rückfrage: Pflicht-Haltepunkt mit Pfad und Code.
        $unsafe = $this->toolResult(3);
        $this->assertSame([['steps[1]', 'processes.proposal_hold_point']], array_map(static fn (array $e): array => [$e['path'], $e['code']], $unsafe['errors']));
        $this->assertSame([['id' => 'warten', 'block' => 'wait', 'in' => 'top'], ['id' => 'zuruecksetzen', 'block' => 'command', 'in' => 'top']], $unsafe['outline']);

        $this->assertTrue($this->toolResult(6)['valid'], json_encode($this->toolResult(6)));
        $this->assertSame(['ende', 'frage.on_timeout'], [$this->toolResult(6)['outline'][2]['id'], $this->toolResult(6)['outline'][2]['in']]);

        // Probelauf bis zum ersten Wartepunkt.
        $checked = $this->toolResult(7);
        $this->assertSame([true, true], [$checked['valid'], $checked['trial']['waiting']]);

        $proposed = $this->toolResult(8);
        $this->assertSame([true, 'proposed', 'process', 30], [$proposed['proposed'], $proposed['status'], $proposed['kind'], $proposed['max_days']]);
        $instance = ProcessInstance::query()->where('assistant_session_id', $session->id)->sole();
        $this->assertSame([ProcessInstance::PROPOSED, 'process'], [$instance->status, $instance->document()['kind']]);
        $this->assertSame([['id' => 'zuruecksetzen', 'command' => 'record.update_where']], (array) ((array) $instance->proposal)['risky']);
    }

    /** Ein Prozess-Entwurf behält seine Blöcke beim Umbenennen; ein Lauf-Entwurf weicht ihm. */
    public function test_draft_process_keeps_a_process_and_replaces_a_run(): void
    {
        $user = $this->person();
        $this->fake
            ->tool('draft_select', ['name' => 'Mahnen', 'table' => 'rechnungen', 'where' => "status = 'offen'"])
            ->tool('draft_process', ['name' => 'Später mahnen'])
            ->tool('draft_step', ['action' => 'add', 'id' => 'warten', 'block' => ['block' => 'wait', 'for' => ['days' => 1]]])
            ->tool('draft_process', ['name' => 'Morgen mahnen'])
            ->text('Gut.');

        $session = $this->ask($user, 'Mahne morgen');

        // Eben begonnen ohne Schritte ist kein Fehler.
        $this->assertSame([[], true, []], [$this->toolResult(2)['outline'], $this->toolResult(2)['valid'], $this->toolResult(2)['errors']]);
        $this->assertSame([['id' => 'warten', 'block' => 'wait', 'in' => 'top']], $this->toolResult(4)['outline']);
        $this->assertSame(['process', ['de' => 'Morgen mahnen']], [$session->draft['definition']['kind'], $session->draft['definition']['name']]);
    }

    /** Abnahme v0.16.0, Befund B12: Setzt die Antwort nur die Trefferkarte, steht die Karte des Vorschlags trotzdem da. */
    public function test_a_proposal_card_the_answer_left_out_is_appended(): void
    {
        $user = $this->person();
        $this->fake
            ->tool('draft_select', ['name' => 'Mahnen', 'table' => 'rechnungen', 'where' => "status = 'offen'"])
            ->tool('draft_step', ['action' => 'add', 'id' => 'mahnen', 'block' => ['block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'coalesce(mahnstufe, 0) + 1']]])
            ->tool('draft_check')
            ->tool('propose_process')
            ->text("Es betrifft 2 Rechnungen.\n\n[[card:c1]]");

        $session = $this->ask($user, 'Mahne alle offenen Rechnungen');

        $html = Livewire::test(AssistantChat::class)->call('open', $session->id)
            ->assertSeeHtml('data-assistant-card="c1"')
            ->assertSeeHtml('data-assistant-card="c2"')
            ->assertSee(__('assistant_chat.cards.review'))
            ->html();
        $this->assertSame(1, substr_count($html, 'data-assistant-card="c2"'), 'Einmal, nicht zusätzlich unter einem Fehler.');
    }

    public function test_cards_of_a_turn_that_ends_at_the_limit_appear_under_the_message(): void
    {
        config(['ai.agent.max_model_calls' => 2]);
        $user = $this->person();
        $this->fake
            ->tool('draft_select', ['name' => 'Mahnen', 'table' => 'rechnungen', 'where' => "status = 'offen'"])
            ->tool('draft_select', ['name' => 'Mahnen', 'table' => 'rechnungen', 'where' => "status = 'offen'"]);

        $session = $this->ask($user, 'Mahne alle offenen Rechnungen');

        Livewire::test(AssistantChat::class)->call('open', $session->id)
            ->assertSee(__('assistant_chat.errors.limit'))
            ->assertSeeHtml('data-assistant-error-cards')
            ->assertSeeHtml('data-assistant-card="c1"')
            ->assertSeeHtml('data-assistant-card="c2"');
    }

    public function test_trial_errors_reach_the_model_as_code_field_and_count_without_values(): void
    {
        $user = $this->person();
        $this->fake
            ->tool('draft_select', ['name' => 'Stornieren', 'table' => 'rechnungen', 'where' => "status = 'offen'"])
            ->tool('draft_step', ['action' => 'add', 'id' => 'status', 'block' => ['block' => 'command', 'command' => 'record.update', 'values' => ['status' => "'storniert'"]]])
            ->tool('draft_check')
            ->text('Der Wert passt nicht.');

        $this->ask($user, 'Storniere die offenen Rechnungen');
        $checked = $this->toolResult(3);

        $this->assertSame([['code' => 'commands.invalid_value', 'count' => 2, 'field' => 'status']], array_map(static function (array $error): array {
            ksort($error);

            return $error;
        }, $checked['trial']['errors']));
        $this->assertStringNotContainsString('storniert', (string) json_encode($checked['trial']));
    }

    public function test_counts_on_a_personal_table_are_below_the_threshold_for_the_model(): void
    {
        $user = $this->person(['data.schueler.view', 'data.schueler.update']);
        $this->fake
            ->tool('draft_select', ['name' => 'Abmelden', 'table' => 'schueler', 'where' => 'aktiv = 1'])
            ->tool('draft_step', ['action' => 'add', 'id' => 'abmelden', 'block' => ['block' => 'command', 'command' => 'record.update', 'values' => ['aktiv' => '0']]])
            ->tool('draft_check')
            ->tool('propose_process')
            ->text('[[card:c2]]');

        $this->ask($user, 'Melde alle Schüler ab');

        $this->assertSame('fewer than 5', $this->toolResult(1)['count']['count']);
        $this->assertSame(['fewer than 5', 'fewer than 5'], [$this->toolResult(3)['hits'], $this->toolResult(3)['trial']['ok']]);
        $this->assertSame('fewer than 5', $this->toolResult(4)['hits']);
    }

    /** Ein Feld des Haupt-Datensatzes liest dessen Tabelle: Ist sie personenbezogen, gilt ihre Schwelle (Nr. 62, 119). */
    public function test_a_master_field_of_a_personal_table_brings_its_threshold(): void
    {
        $this->service()->addField($this->table('rechnungen'), ['name' => 'schueler', 'label' => 'Schüler', 'type' => 'relation', 'options' => ['table' => 'schueler', 'display_field' => 'nachname']]);
        $invoice = DynamicRecord::forTable($this->table('rechnungen'))->newQuery()->where('nummer', 'R-1')->firstOrFail();
        $pupil = DynamicRecord::forTable($this->table('schueler'))->newQuery()->where('nachname', 'Meier')->firstOrFail();
        app(RecordWriter::class)->update($invoice, ['schueler' => $pupil->id]);
        $user = $this->person(['data.rechnungen.view', 'data.rechnungen.update', 'data.schueler.view']);
        $this->fake
            ->tool('draft_select', ['name' => 'Mahnen', 'table' => 'rechnungen', 'where' => "status = 'offen' and contains(schueler.nachname, 'meier')"])
            ->tool('draft_step', ['action' => 'add', 'id' => 'mahnen', 'block' => ['block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => '1']]])
            ->tool('draft_check')
            ->text('Geprüft.');

        $this->ask($user, 'Mahne die offenen Rechnungen von Meier');

        $this->assertSame('fewer than 5', $this->toolResult(1)['count']['count']);
        $this->assertSame('fewer than 5', $this->toolResult(3)['hits']);
    }

    public function test_a_master_field_only_in_a_value_brings_the_threshold_too(): void
    {
        $this->service()->addField($this->table('rechnungen'), ['name' => 'schueler', 'label' => 'Schüler', 'type' => 'relation', 'options' => ['table' => 'schueler', 'display_field' => 'nachname']]);
        $user = $this->person(['data.rechnungen.view', 'data.rechnungen.update', 'data.schueler.view']);
        $this->fake
            ->tool('draft_select', ['name' => 'Mahnen', 'table' => 'rechnungen', 'where' => "status = 'offen'"])
            ->tool('draft_step', ['action' => 'add', 'id' => 'mahnen', 'block' => ['block' => 'command', 'command' => 'record.update', 'values' => ['nummer' => 'schueler.nachname']]])
            ->tool('draft_check')
            ->text('Geprüft.');

        $this->ask($user, 'Schreibe den Nachnamen in die Nummer');

        $this->assertSame(2, $this->toolResult(1)['count']['count']);
        $this->assertSame('fewer than 5', $this->toolResult(3)['hits']);
    }

    public function test_status_pause_and_a_follow_up_step_go_by_the_card_id(): void
    {
        $user = $this->person();
        $this->fake
            ->tool('draft_select', ['name' => 'Mahnen', 'table' => 'rechnungen', 'where' => "status = 'offen'"])
            ->tool('draft_step', ['action' => 'add', 'id' => 'mahnen', 'block' => ['block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'coalesce(mahnstufe, 0) + 1']]])
            ->tool('propose_process')
            ->text('[[card:c2]]');
        $session = $this->ask($user, 'Mahne alle offenen Rechnungen');
        $instance = ProcessInstance::query()->where('assistant_session_id', $session->id)->sole();

        // Die Person gibt frei; die Arbeit läuft noch nicht, der Assistent hält an.
        $this->actingAs($user);
        $instance = app(ProcessService::class)->approve($instance, $user);
        $this->fake->reset()->tool('process_pause', ['run' => 'c2'])->tool('process_status', ['run' => 'c2'])->text('Angehalten.');
        $this->ask($user, 'Halte den Lauf an', $session);

        $this->assertSame(['card' => 'c3', 'status' => 'paused'], $this->toolResult(1));
        $status = $this->toolResult(2);
        $this->assertSame(['paused', 2, 0], [$status['status'], $status['hits'], $status['processed']]);
        $this->assertSame(ProcessInstance::PAUSED, $instance->refresh()->status);

        // Fortsetzen ist Sache der Person; danach schliesst ein weiterer Schritt an (Stufe B).
        app(WorkService::class)->drive(WorkItem::query()->findOrFail(app(ProcessService::class)->resume($instance, $user)->work_item_id));
        $this->assertSame([1, 3], [$this->level('R-1'), $this->level('R-2')]);

        $this->fake->reset()
            ->tool('draft_select', ['name' => 'Dritte Mahnung bezahlt', 'table' => 'rechnungen', 'where' => 'mahnstufe >= 3'])
            ->tool('draft_step', ['action' => 'add', 'id' => 'bezahlt', 'block' => ['block' => 'command', 'command' => 'record.update', 'values' => ['status' => "'bezahlt'"]]])
            ->tool('propose_process', ['after' => 'c2'])
            ->tool('process_status', ['run' => 'c1'])
            ->text('[[card:c6]]');
        $this->ask($user, 'Setze die Rechnungen mit dritter Mahnung auf bezahlt', $session);

        $next = ProcessInstance::query()->where('assistant_session_id', $session->id)->where('status', ProcessInstance::PROPOSED)->sole();
        $this->assertSame([$instance->id, 'assistant:'.$instance->uuid], [$next->parent_id, $next->run()]);

        // Eine Karte ohne Lauf (Trefferliste) ist kein Verweis auf einen Lauf.
        $unknown = $this->fake->results(4)[0];
        $this->assertTrue($unknown['error']);
        $this->assertSame('assistant.run_unknown', json_decode($unknown['content'], true)['error']);
    }

    public function test_a_run_of_another_session_is_not_reachable_by_its_card(): void
    {
        $user = $this->person();
        $this->fake->tool('process_status', ['run' => 'c1'])->text('Unbekannt.');
        $this->ask($user, 'Wie steht der Lauf?');

        $this->assertSame('assistant.run_unknown', $this->fakeError(1));
    }

    private function fakeError(int $call): string
    {
        return (string) json_decode($this->fake->results($call)[0]['content'], true)['error'];
    }

    private function table(string $name): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName($name);
    }

    private function level(string $nummer): ?int
    {
        $value = DynamicRecord::forTable($this->table('rechnungen'))->newQuery()->withoutRowAccess()->where('nummer', $nummer)->value('mahnstufe');

        return $value === null ? null : (int) $value;
    }

    /** @param  list<string>|null  $permissions */
    private function person(?array $permissions = null): User
    {
        $role = Role::query()->create(['name' => 'sekretariat', 'guard_name' => 'web', 'app_id' => $this->testApp->id]);
        $role->givePermissionTo(['assistant.data', ...($permissions ?? ['data.rechnungen.view', 'data.rechnungen.update'])]);
        $user = User::factory()->create(['current_app_id' => $this->testApp->id]);
        $user->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    private function ask(User $user, string $question, ?AssistantSession $session = null): AssistantSession
    {
        $this->actingAs($user);
        $session = app(DataAssistant::class)->ask($user, $session, $question);
        $item = WorkItem::query()->findOrFail($session->work_item_id);

        while ($item->isOpen()) {
            $item = app(WorkRunner::class)->advance($item, 60);
        }

        return $session->refresh();
    }

    /** @return array<string, mixed> Ergebnis des Werkzeugs, das die Anfrage $call beantwortet (ohne Fehler) */
    private function toolResult(int $call): array
    {
        $result = $this->fake->results($call)[0];
        $this->assertFalse($result['error'], $result['content']);

        return (array) json_decode($result['content'], true);
    }
}
