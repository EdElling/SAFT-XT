<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Commands\Card;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Write\RecordWriter;
use App\Filament\Pages\DynamicDataPage;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Livewire\ProcessInstanceMonitor;
use App\Livewire\ProcessStepsTable;
use App\Models\App;
use App\Models\DynamicRecord;
use App\Models\ProcessInstance;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Processes\ProcessHitsFilter;
use App\Processes\ProcessSummary;
use Filament\Actions\Action;
use Livewire\Livewire;
use Tests\Support\CoversReadSite;

/**
 * Instanzseite eines Laufs (B-142 P1a.2 Teil 2, PROCESSES.md §7.7): Vorschau mit Abwahl nur sichtbarer Treffer,
 * Bestätigen, Abbrechen, Fortsetzen, Protokoll ohne Werte; eingefrorene Trefferliste in der Datenansicht (?process=) und
 * Karten. Sicherheitsfälle: fremde Personen und Verwaltung einer anderen App sehen weder Instanz noch Treffer.
 */
#[CoversReadSite('app/Livewire/ProcessInstanceMonitor.php')]
class ProcessInstancePageTest extends ProcessTestCase
{
    public function test_the_preview_lists_the_hits_and_confirming_skips_the_deselected_ones(): void
    {
        $instance = $this->start($this->define($this->dunning()));
        $this->get(ProcessInstanceResource::getUrl('view', ['record' => $instance]))->assertOk();

        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->assertSeeHtml('data-preview-row="'.$this->invoices['R-1'].'"')
            ->assertSeeHtml('data-preview-row="'.$this->invoices['R-2'].'"')
            ->assertDontSeeHtml('data-preview-row="'.$this->invoices['R-4'].'"')
            ->call('toggle', (string) $this->invoices['R-2'])
            ->call('confirm');

        $this->drive($instance);

        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertSame([1, 2], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
    }

    public function test_hits_without_read_permission_appear_only_as_a_count(): void
    {
        $definition = $this->define($this->dunning());
        $user = $this->person([$definition->runPermission(), ...self::dataRights('view')]);
        $role = Role::query()->where('name', 'Buchhaltung')->sole();
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $this->table()->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile('mahnstufe = 2', $this->table())]);
        $instance = $this->start($definition, ['stichtag' => '2026-12-06'], $user);

        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->assertSeeHtml('data-preview-row="'.$this->invoices['R-2'].'"')
            ->assertDontSeeHtml('data-preview-row="'.$this->invoices['R-1'].'"')
            ->assertSee(trans_choice('processes.ui.preview.hidden', 1, ['count' => 1]))
            ->assertDontSee('R-1');
    }

    /** Abnahme v0.16.0, Befund B6: Wer die Läufe verwaltet, aber die Tabelle nicht lesen darf, sieht keine Zeilen. */
    public function test_managers_without_read_permission_on_the_table_see_no_hit_rows(): void
    {
        $instance = $this->start($this->define($this->dunning()));

        $this->actingAs($this->person([self::manage()], 'Verwaltung'));

        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->assertSee(__('processes.ui.preview.empty'))
            ->assertDontSeeHtml('data-preview-row=')
            ->assertSee(trans_choice('processes.ui.preview.hidden', 2, ['count' => 2]))
            ->assertDontSee('R-1');
    }

    public function test_the_protocol_shows_the_message_of_the_code(): void
    {
        $instance = $this->start($this->define($this->dunning()));
        app(RecordWriter::class)->update(DynamicRecord::forTable($this->table())->newQuery()->findOrFail($this->invoices['R-1']), ['nummer' => 'R-1-neu']);
        $this->confirm($instance);

        Livewire::test(ProcessStepsTable::class, ['instanceId' => $instance->id])
            ->assertSee(__('processes.codes.processes_hit_changed'))
            ->assertSee('processes.hit_changed');
    }

    public function test_the_protocol_reads_as_steps_in_words_and_hides_internal_entries(): void
    {
        $definition = $this->define($this->dunning());
        $instance = $this->confirm($this->start($definition));
        $texts = app(ProcessSummary::class)->stepTexts($definition->currentVersion()?->document() ?? []);

        Livewire::test(ProcessStepsTable::class, ['instanceId' => $instance->id])
            ->assertSee($texts['mahnen'])
            ->assertSee(__('commands.record.update.label'))
            ->assertSee('#'.$this->invoices['R-1'].' „R-1“')
            ->assertDontSee(__('processes.ui.steps.hit_done'))
            ->set('tableFilters.hide_internal.isActive', false)
            ->assertSee(__('processes.ui.steps.hit_done'));
    }

    /** Kurzbezeichnung nur für Datensätze, die die Person sieht (Nr. 37); sonst nur der Schlüssel. */
    #[CoversReadSite('app/Livewire/ProcessStepsTable.php')]
    public function test_the_protocol_names_only_records_the_viewer_may_see(): void
    {
        $definition = $this->define($this->dunning());
        $user = $this->person([$definition->runPermission(), ...self::dataRights('view')]);
        $role = Role::query()->where('name', 'Buchhaltung')->sole();
        // Nach dem Lauf hat R-2 Mahnstufe 3 und R-1 Mahnstufe 1: die Person sieht nur R-2.
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $this->table()->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile('mahnstufe >= 3', $this->table())]);
        $instance = $this->start($definition, ['stichtag' => '2026-12-06'], $user);
        $this->confirm($instance, [], $user);
        $this->actingAs($user);

        Livewire::test(ProcessStepsTable::class, ['instanceId' => $instance->id])
            ->assertSee('#'.$this->invoices['R-2'].' „R-2“')
            ->assertSee('#'.$this->invoices['R-1'])
            ->assertDontSee('„R-1“');
    }

    public function test_a_run_paused_after_an_error_resumes(): void
    {
        $document = $this->dunning();
        $document['steps'][2]['on_error'] = 'pause';
        $instance = $this->start($this->define($document));
        app(RecordWriter::class)->update(DynamicRecord::forTable($this->table())->newQuery()->findOrFail($this->invoices['R-1']), ['nummer' => 'R-1-neu']);
        $instance = $this->confirm($instance);
        $this->assertSame(ProcessInstance::PAUSED, $instance->status);

        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->assertSeeHtml('data-process-resume')
            ->call('resume');

        $this->assertSame(ProcessInstance::DONE, $this->drive($instance)->status);
        $this->assertSame(3, $this->value('R-2', 'mahnstufe'));
    }

    public function test_a_run_paused_by_its_limit_offers_only_cancelling(): void
    {
        $instance = $this->confirm($this->start($this->define($this->dunning(['limits' => ['max_records' => 1]]))));
        $this->assertSame(ProcessInstance::PAUSED, $instance->status);

        Livewire::test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->assertDontSeeHtml('data-process-resume')
            ->assertSeeHtml('data-process-limit')
            ->call('resume')
            ->assertNotified(__('processes.errors.limit_paused'))
            // Nachfrage im Dialog von SAFT, nicht im Fenster des Browsers (Abnahme v0.16.0, Befund B4).
            ->assertActionExists('cancel', static fn (Action $action): bool => $action->isConfirmationRequired()
                && $action->getModalHeading() === 'Soll der Lauf abgebrochen werden?')
            ->assertDontSeeHtml('wire:confirm')
            ->callAction('cancel');

        $this->assertSame(ProcessInstance::CANCELLED, $instance->refresh()->status);
    }

    public function test_others_do_not_see_the_instance_or_its_hits(): void
    {
        $definition = $this->define($this->dunning());
        $starter = $this->person([$definition->runPermission(), ...self::dataRights('view')]);
        $instance = $this->start($definition, ['stichtag' => '2026-12-06'], $starter);
        $colleague = User::factory()->create()->assignRole(Role::query()->where('name', 'Buchhaltung')->sole());
        $other = App::query()->create(['name' => ['de' => 'Lager'], 'prefix' => 'lag', 'sort_order' => 20, 'is_active' => true]);
        $foreignManager = User::factory()->create()->assignRole(
            Role::query()->create(['name' => 'Lager-Admin', 'guard_name' => 'web', 'app_id' => $other->id])->givePermissionTo([self::manage()]),
        );

        $url = ProcessInstanceResource::getUrl('view', ['record' => $instance]);
        $this->actingAs($starter)->get($url)->assertOk();
        $this->actingAs($this->person([self::manage(), ...self::dataRights('view')], 'Verwaltung'))->get($url)->assertOk();

        foreach ([$colleague, $foreignManager] as $user) {
            $this->actingAs($user)->get($url)->assertNotFound();
            $this->assertNull(ProcessHitsFilter::instance($this->table(), $instance->uuid));
            $this->assertNull(Card::instance('Lauf', $instance->uuid)->url());
        }
    }

    public function test_the_data_view_shows_the_frozen_hits_of_an_instance(): void
    {
        $instance = $this->start($this->define($this->dunning()));
        $records = DynamicRecord::forTable($this->table())->newQuery()->findMany(array_values($this->invoices))->keyBy('id');

        Livewire::withQueryParams(['process' => $instance->uuid])->test(DynamicDataPage::class, ['table' => 'rechnungen'])
            ->assertSet('transientTableView', true)
            ->assertCanSeeTableRecords([$records[$this->invoices['R-1']], $records[$this->invoices['R-2']]])
            ->assertCanNotSeeTableRecords([$records[$this->invoices['R-3']], $records[$this->invoices['R-4']], $records[$this->invoices['R-5']]])
            ->call('removeTableFilter', ProcessHitsFilter::NAME)
            ->assertRedirect(DynamicDataPage::urlFor('rechnungen'));

        // Unbekannte Instanz: Meldung, es gilt die gespeicherte Ansicht.
        Livewire::withQueryParams(['process' => '00000000-0000-0000-0000-000000000000'])->test(DynamicDataPage::class, ['table' => 'rechnungen'])
            ->assertSet('processInstance', null)
            ->assertNotified(__('processes.ui.filter.missing'));
    }

    public function test_cards_of_an_instance_link_to_the_frozen_hits_and_the_instance_page(): void
    {
        $instance = $this->start($this->define($this->dunning()));
        $where = (string) $this->dunning()['steps'][0]['where'];

        $this->assertSame(DynamicDataPage::urlFor('rechnungen', process: $instance->uuid), Card::preview('Vorschau', 'rechnungen', $where, $instance->uuid)->url());
        $this->assertSame(ProcessInstanceResource::getUrl('view', ['record' => $instance]), Card::instance('Lauf', $instance->uuid)->url());
        $this->assertNull(Card::hits('Treffer', 'rechnungen', $where)->url(), 'Ohne Instanz öffnet eine Auswahl mit param() keinen Sprunglink.');
    }
}
