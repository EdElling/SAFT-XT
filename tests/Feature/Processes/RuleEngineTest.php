<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Models\DynamicRecord;
use App\Models\RuleRun;
use App\Models\User;

/** Regeln vor dem Speichern im Schreibweg (B-142 P2.1, RULES.md §4.2, ARCHITECTURE Nr. 78). */
final class RuleEngineTest extends RuleTestCase
{
    /** @param  array<string, mixed>  $values */
    private function enrol(array $values = []): DynamicRecord
    {
        return $this->writer()->create($this->rulesTable(), ['name' => 'Anna', 'kurs' => $this->course, 'status' => 'neu', ...$values]);
    }

    private function fresh(DynamicRecord $record): DynamicRecord
    {
        return DynamicRecord::forTable($this->rulesTable())->newQuery()->withoutRowAccess()->findOrFail($record->getKey());
    }

    private function rejection(callable $write): BusinessRuleException
    {
        try {
            $write();
        } catch (BusinessRuleException $e) {
            return $e;
        }

        $this->fail('Die Regel hat nicht abgelehnt.');
    }

    private function courseFull(): void
    {
        $this->defineRule($this->rule('kurs_voll', ['events' => ['created'], 'when' => 'kurs.belegt >= kurs.plaetze'], [
            ['id' => 'ablehnen', 'block' => 'reject', 'message' => ['de' => 'Der Kurs {{kurs.titel}} ist voll.', 'en' => 'Course {{kurs.titel}} is full.']],
        ]));
    }

    public function test_reject_rolls_back_names_the_rule_and_is_protocolled(): void
    {
        $this->courseFull();
        $this->enrol();
        $this->enrol(['name' => 'Ben']);

        $e = $this->rejection(fn () => $this->enrol(['name' => 'Cleo']));

        $this->assertSame('rules.rejected', $e->errorCode);
        $this->assertSame('Der Kurs Gitarre ist voll. (Regel „Regel kurs_voll“)', $e->getMessage());
        $this->assertSame(2, DynamicRecord::forTable($this->rulesTable())->newQuery()->withoutRowAccess()->count());

        $run = RuleRun::query()->sole();
        $this->assertSame([RuleRun::REJECTED, 'created', 'anmeldungen', 'rules.rejected', $this->admin->id], [$run->outcome, $run->trigger, $run->table, $run->message, $run->user_id]);
    }

    public function test_rejections_in_a_trial_are_not_protocolled(): void
    {
        $this->courseFull();
        $this->enrol();
        $this->enrol(['name' => 'Ben']);
        $this->rejection(fn () => $this->enrol(['name' => 'Cleo']));
        $this->assertSame(1, RuleRun::query()->count());

        $this->writer()->trial(function (): void {
            try {
                $this->enrol(['name' => 'Dora']);
            } catch (BusinessRuleException) {
            }
        });

        $this->assertSame(1, RuleRun::query()->count());
    }

    public function test_set_writes_values_and_old_and_changed_see_the_change(): void
    {
        $this->defineRule($this->rule('bestaetigen', ['events' => ['updated'], 'fields' => ['status'], 'when' => "changed(status) and old(status) = 'neu' and status = 'bestaetigt'"], [
            ['id' => 'datum', 'block' => 'set', 'values' => ['bestaetigt_am' => 'today()', 'bemerkung' => "'bestätigt'"]],
        ]));
        $this->defineRule($this->rule('nicht_zurueck', ['events' => ['updated'], 'when' => "old(status) = 'bestaetigt' and status = 'neu'"], [
            ['id' => 'nein', 'block' => 'reject', 'message' => 'Eine Bestätigung wird nicht zurückgenommen.'],
        ]), 1);

        $record = $this->enrol();
        $this->assertNull($this->fresh($record)->getAttribute('bestaetigt_am'));

        $this->writer()->update($this->fresh($record), ['name' => 'Anna B.']);
        $this->assertNull($this->fresh($record)->getAttribute('bestaetigt_am'), 'fields: nur bei Änderung des Status');

        $this->writer()->update($this->fresh($record), ['status' => 'bestaetigt']);
        $this->assertSame(now()->toDateString(), substr((string) $this->fresh($record)->getAttribute('bestaetigt_am'), 0, 10));
        $this->assertSame('bestätigt', $this->fresh($record)->getAttribute('bemerkung'));

        $e = $this->rejection(fn () => $this->writer()->update($this->fresh($record), ['status' => 'neu']));
        $this->assertStringContainsString('nicht zurückgenommen', $e->getMessage());
        $this->assertSame('bestaetigt', $this->fresh($record)->getAttribute('status'));
    }

    public function test_changed_on_create_means_filled(): void
    {
        $this->defineRule($this->rule('anlegen', ['events' => ['created'], 'when' => 'changed(bemerkung)'], [
            ['id' => 'nein', 'block' => 'reject', 'message' => 'abgelehnt'],
        ]));

        $this->rejection(fn () => $this->enrol(['bemerkung' => 'x']));
        $this->enrol();
        $this->assertSame(1, DynamicRecord::forTable($this->rulesTable())->newQuery()->withoutRowAccess()->count());
    }

    public function test_delete_rule_rejects_and_keeps_the_record(): void
    {
        $this->defineRule($this->rule('nicht_loeschen', ['events' => ['deleted'], 'when' => "status = 'bestaetigt'"], [
            ['id' => 'nein', 'block' => 'reject', 'message' => 'Bestätigte Anmeldungen bleiben.'],
        ]));

        $open = $this->enrol();
        $confirmed = $this->enrol(['name' => 'Ben', 'status' => 'bestaetigt']);

        $this->writer()->delete($this->fresh($open));
        $this->rejection(fn () => $this->writer()->delete($this->fresh($confirmed)));

        $this->assertNotNull($this->fresh($confirmed));
        $this->assertSame('deleted', RuleRun::query()->sole()->trigger);
    }

    public function test_rules_run_in_their_order_and_later_rules_see_earlier_values(): void
    {
        $first = $this->defineRule($this->rule('zehn', ['events' => ['created']], [['id' => 'setzen', 'block' => 'set', 'values' => ['betrag' => '10']]]), 1);
        $this->defineRule($this->rule('doppelt', ['events' => ['created']], [['id' => 'setzen', 'block' => 'set', 'values' => ['betrag' => 'betrag * 2']]]), 2);

        $this->assertEquals(20, $this->fresh($this->enrol())->getAttribute('betrag'));

        $first->update(['sort_order' => 3]);
        $this->assertEquals(10, $this->fresh($this->enrol(['name' => 'Ben', 'betrag' => 1]))->getAttribute('betrag'));
    }

    public function test_seeding_and_without_rules_skip_rules_and_unapproved_rules_do_not_run(): void
    {
        $this->defineRule($this->rule('immer', ['events' => ['created']], [['id' => 'nein', 'block' => 'reject', 'message' => 'nie']]), approve: false);
        $this->enrol();

        $this->defineRule($this->rule('immer2', ['events' => ['created']], [['id' => 'nein', 'block' => 'reject', 'message' => 'nie']]));
        $this->writer()->create($this->rulesTable(), ['name' => 'Saat'], WriteOptions::seed());
        $this->writer()->create($this->rulesTable(), ['name' => 'Ohne'], (new WriteOptions)->withoutRules());
        $this->rejection(fn () => $this->enrol(['name' => 'Ben']));

        $this->assertSame(3, DynamicRecord::forTable($this->rulesTable())->newQuery()->withoutRowAccess()->count());
    }

    public function test_rule_whose_approval_no_longer_holds_is_switched_off_and_managers_are_told(): void
    {
        $approver = $this->superAdmin();
        $definition = $this->defineRule($this->rule('immer', ['events' => ['created']], [['id' => 'nein', 'block' => 'reject', 'message' => 'nie']]), approver: $approver);
        $approver->update(['is_active' => false]);

        $this->enrol();

        $this->assertFalse($definition->refresh()->is_active);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->admin->id]);
        $this->enrol(['name' => 'Ben']);
        $this->assertSame(2, DynamicRecord::forTable($this->rulesTable())->newQuery()->withoutRowAccess()->count());
    }

    public function test_has_role_and_user_fields_compare_with_the_writing_person(): void
    {
        $lead = $this->person([], 'Leitung');
        $this->defineRule($this->rule('nur_leitung', ['events' => ['updated'], 'when' => "has_role('Leitung') = 0 and isblank(verantwortlich) = 0 and verantwortlich <> user()"], [
            ['id' => 'nein', 'block' => 'reject', 'message' => 'Nur die verantwortliche Person oder die Leitung ändert.'],
        ]));
        $other = User::factory()->create();
        $record = $this->enrol(['verantwortlich' => $this->admin->id]);

        $this->writer()->update($this->fresh($record), ['bemerkung' => 'selbst']);

        $this->actingAs($lead);
        $this->writer()->update($this->fresh($record), ['bemerkung' => 'Leitung']);

        $this->actingAs($other);
        $this->rejection(fn () => $this->writer()->update($this->fresh($record), ['bemerkung' => 'fremd']));
        $this->assertSame('Leitung', $this->fresh($record)->getAttribute('bemerkung'));
    }

    public function test_formula_error_at_runtime_rejects_with_failed(): void
    {
        $this->defineRule($this->rule('teilen', ['events' => ['created']], [['id' => 'setzen', 'block' => 'set', 'values' => ['betrag' => '10 / betrag']]]));

        $e = $this->rejection(fn () => $this->enrol(['betrag' => 0]));

        $this->assertSame('rules.failed', $e->errorCode);
        $this->assertSame(RuleRun::ERROR, RuleRun::query()->sole()->outcome);
    }
}
