<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Processes\ProcessValidator;
use App\Processes\Rules\RuleSummary;
use PHPUnit\Framework\Attributes\DataProvider;

/** Prüfen der Regeln (B-142 P2.1, RULES.md §4.1): Fehler mit Pfad und Code, abgeleitete Wirkung, Zusammenfassung. */
final class RuleValidatorTest extends RuleTestCase
{
    /**
     * @param  array<string, mixed>  $document
     * @return list<string>
     */
    private function codes(array $document): array
    {
        $result = app(ProcessValidator::class)->validate($document, (int) $this->rulesTable()->app_id);

        return array_map(static fn (array $e): string => $e['path'].' '.$e['code'], $result->errors);
    }

    public function test_a_valid_rule_derives_its_effect(): void
    {
        $document = $this->rule('bestaetigen', ['events' => ['updated'], 'fields' => ['status'], 'when' => 'kurs.belegt < kurs.plaetze and changed(status)'], [
            ['id' => 'datum', 'block' => 'set', 'values' => ['bestaetigt_am' => 'today()']],
        ]);
        $result = app(ProcessValidator::class)->validate($document, (int) $this->rulesTable()->app_id);

        $this->assertSame(['processes.effect_missing'], array_values(array_unique(array_column($result->errors, 'code'))), 'nur die (leere) Deklaration fehlt');
        $this->assertEqualsCanonicalizing([
            ['command' => 'record.update', 'table' => 'anmeldungen'],
            ['command' => 'record.search', 'table' => 'kurse'],
        ], $result->derivedEffect()->toArray());
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string}> */
    public static function invalid(): array
    {
        $reject = [['id' => 'nein', 'block' => 'reject', 'message' => 'nein']];

        return [
            'Phase unbekannt' => [['phase' => 'during'], 'phase rules.phase'],
            'reject nachher' => [['phase' => 'after'], 'steps[0].block rules.block_after'],
            'Befehl vorher' => [['steps' => [['id' => 'x', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => 'x']]], 'steps[0].block rules.block'],
            'Ereignis unbekannt' => [['trigger' => ['on' => 'record', 'table' => 'anmeldungen', 'events' => ['saved']]], 'trigger.events rules.events'],
            'fields ohne updated' => [['trigger' => ['on' => 'record', 'table' => 'anmeldungen', 'events' => ['created'], 'fields' => ['status']]], 'trigger.fields rules.fields_updated'],
            'Tabelle unbekannt' => [['trigger' => ['on' => 'record', 'table' => 'gibtsnicht', 'events' => ['created']]], 'trigger.table processes.unknown_table'],
            'Bedingung falsch' => [['trigger' => ['on' => 'record', 'table' => 'anmeldungen', 'events' => ['created'], 'when' => 'gibtsnicht = 1']], 'trigger.when processes.invalid_condition'],
            'Rolle unbekannt' => [['trigger' => ['on' => 'record', 'table' => 'anmeldungen', 'events' => ['created'], 'when' => "has_role('Niemand') = 1"]], 'trigger.when processes.invalid_condition'],
            'Block unbekannt' => [['steps' => [['id' => 'x', 'block' => 'notify']]], 'steps[0].block rules.block'],
            'ohne Meldung' => [['steps' => [['id' => 'x', 'block' => 'reject']]], 'steps[0].message rules.message'],
            'Bedingung je Block' => [['steps' => [['id' => 'x', 'block' => 'reject', 'message' => 'nein', 'when' => 'betrag > 0']]], 'steps[0].when processes.unknown_key'],
            'Angabe beim Setzen' => [['steps' => [['id' => 'x', 'block' => 'set', 'values' => ['bemerkung' => "'x'"], 'where' => 'betrag > 0']]], 'steps[0].where processes.unknown_key'],
            'berechnetes Feld setzen' => [['trigger' => ['on' => 'record', 'table' => 'kurse', 'events' => ['created']], 'steps' => [['id' => 'x', 'block' => 'set', 'values' => ['belegt' => '1']]]], 'steps[0].values.belegt processes.field_not_writable'],
            'Setzen beim Löschen' => [['trigger' => ['on' => 'record', 'table' => 'anmeldungen', 'events' => ['deleted']], 'steps' => [['id' => 'x', 'block' => 'set', 'values' => ['bemerkung' => "'x'"]]]], 'steps[0] rules.set_deleted'],
            'doppelte id' => [['steps' => [...$reject, ...$reject]], 'steps[1].id processes.block_id_duplicate'],
            'Wirkung fremd' => [['effect' => [['command' => 'record.delete', 'table' => 'anmeldungen']]], 'effect[0].command rules.effect_command'],
            'Wirkung fehlt' => [['effect' => [['command' => 'record.search', 'table' => 'anmeldungen']], 'steps' => [['id' => 'x', 'block' => 'set', 'values' => ['bemerkung' => "'x'"]]]], 'effect processes.effect_missing'],
        ];
    }

    /** @param  array<string, mixed>  $overrides */
    #[DataProvider('invalid')]
    public function test_invalid_rules_report_path_and_code(array $overrides, string $expected): void
    {
        $document = [...$this->rule('regel', [], [['id' => 'nein', 'block' => 'reject', 'message' => 'nein']]), ...$overrides];

        $this->assertContains($expected, $this->codes($document));
    }

    public function test_setting_a_required_field_under_a_condition_warns_that_it_may_stay_empty(): void
    {
        $this->service()->addField($this->rulesTable(), ['name' => 'erfasst_am', 'label' => 'Erfasst am', 'type' => 'date', 'is_required' => true]);
        $document = $this->rule('erfassen', ['events' => ['created'], 'when' => 'isblank(erfasst_am)'], [
            ['id' => 'heute', 'block' => 'set', 'values' => ['erfasst_am' => 'today()', 'bemerkung' => "'neu'"]],
        ], [['command' => 'record.update', 'table' => 'anmeldungen']]);
        $result = app(ProcessValidator::class)->validate($document, (int) $this->rulesTable()->app_id);

        $this->assertSame([], $result->errors);
        $this->assertSame([['steps[0].values.erfasst_am', 'rules.required_set_condition']], array_map(static fn (array $w): array => [$w['path'], $w['code']], $result->warnings));
        $this->assertStringContainsString('„Erfasst am“ ist ein Pflichtfeld', $result->warnings[0]['message']);
    }

    public function test_summary_reads_like_a_sentence(): void
    {
        $lines = app(RuleSummary::class)->lines($this->rule('kurs_voll', ['events' => ['created', 'updated'], 'when' => 'kurs.belegt >= kurs.plaetze'], [
            ['id' => 'ablehnen', 'block' => 'reject', 'message' => 'Der Kurs ist voll.'],
        ]));
        $text = implode("\n", array_map(static fn (array|string $line): string => is_array($line) ? implode(' ', array_map('strval', $line)) : $line, $lines));

        $this->assertStringContainsString('Anmeldungen', $text);
        $this->assertStringContainsString('kurs.belegt >= kurs.plaetze', $text);
        $this->assertStringContainsString('Der Kurs ist voll.', $text);
    }
}
