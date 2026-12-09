<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Commands\FieldRuleException;
use App\Processes\ParamSuggestions;
use Carbon\CarbonImmutable;

/**
 * B-228 (Nachtrag zu ARCHITECTURE Nr. 51): Welche festen Werte eines Laufs des Assistenten SAFT beim Speichern als
 * Parameter vorschlägt, wie gleiche zusammengehen, wie ein Datum relativ wird und wie `param(name)` eingesetzt wird.
 */
class ParamSuggestionsTest extends ProcessTestCase
{
    public function test_it_suggests_compared_and_literal_values_but_never_calculations(): void
    {
        $suggestions = $this->suggestions()->suggest($this->proposal(), $this->reference());

        $this->assertSame(
            [
                ['status', 'text', "'offen'", false, ['Status']],
                ['mahnstufe', 'number', '3', false, ['Mahnstufe', 'Mahnstufe']],
                ['faellig_am', 'date', 'add_days(today(), -30)', true, ['Fällig am']],
                ['gebuehr', 'number', '5', false, ['Gebühr']],
                ['gebuehr_2', 'number', '20', false, ['Gebühr (2)']],
            ],
            array_map(static fn (array $s): array => [$s['name'], $s['type'], $s['default'], $s['chosen'], array_fill(0, count($s['places']), $s['label']['de'] ?? '')], $suggestions),
        );
        $this->assertSame(['select', 'if'], array_column($suggestions[1]['places'], 'kind'));
        $this->assertSame([['kind' => 'value', 'text' => 'gebuehr = 20']], $suggestions[4]['places']);
    }

    public function test_relative_dates_stay_and_a_date_on_the_start_day_becomes_today(): void
    {
        $document = $this->proposal("faellig_am <= '2026-12-09' or gemahnt_am < add_days(today(), -7) or faellig_am > today()");

        $dates = array_values(array_filter($this->suggestions()->suggest($document, $this->reference()), static fn (array $s): bool => $s['type'] === 'date'));

        $this->assertSame([['today()', true], ['add_days(today(), -7)', false], ['today()', false]], array_map(static fn (array $s): array => [$s['default'], $s['chosen']], $dates));
    }

    public function test_apply_replaces_only_the_chosen_values_in_place_and_adds_the_parameters(): void
    {
        $document = $this->suggestions()->apply($this->proposal(), [
            'faellig_am' => ['label' => 'Stichtag', 'default' => ''],
            'mahnstufe' => ['label' => '', 'default' => '2'],
        ], $this->reference(), 'de');

        $this->assertSame("status = 'offen' and mahnstufe < param(mahnstufe) and faellig_am < param(faellig_am) and coalesce(gebuehr, 0) > 5", $document['steps'][0]['where']);
        $this->assertSame('mahnstufe < param(mahnstufe)', $document['steps'][1]['do'][1]['condition']);
        $this->assertSame(['mahnstufe' => 'mahnstufe + 1', 'gebuehr' => '20', 'gemahnt_am' => 'today()'], $document['steps'][1]['do'][0]['values']);
        $this->assertSame([
            ['name' => 'mahnstufe', 'type' => 'number', 'label' => ['de' => 'Mahnstufe'], 'default' => '2', 'required' => true],
            ['name' => 'faellig_am', 'type' => 'date', 'label' => ['de' => 'Stichtag'], 'default' => 'add_days(today(), -30)', 'required' => true],
        ], $document['params']);
    }

    public function test_a_default_with_fields_is_rejected(): void
    {
        $this->expectException(FieldRuleException::class);

        $this->suggestions()->apply($this->proposal(), ['faellig_am' => ['default' => 'gemahnt_am']], $this->reference(), 'de');
    }

    private function suggestions(): ParamSuggestions
    {
        return app(ParamSuggestions::class);
    }

    private function reference(): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-12-09 10:15');
    }

    /** @return array<string, mixed> Vorschlag des Assistenten mit festen Werten in Auswahl, Bedingung und Werten */
    private function proposal(string $where = "status = 'offen' and mahnstufe < 3 and faellig_am < '2026-11-09' and coalesce(gebuehr, 0) > 5"): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'run',
            'name' => ['de' => 'Mahnen'],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => $where],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'mahnstufe + 1', 'gebuehr' => '20', 'gemahnt_am' => 'today()']],
                    ['id' => 'wenn', 'block' => 'if', 'condition' => 'mahnstufe < 3', 'then' => [
                        ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => ['de' => 'Stufe 3']],
                    ]],
                ]],
            ],
        ];
    }
}
