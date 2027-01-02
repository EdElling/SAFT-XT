<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Apps\Definition\SaftMinimum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** `app.saft_min` nach den Bestandteilen des Pakets (B-293, Nr. 109): höchste Fassung, erkannt an der Struktur. */
class SaftMinimumTest extends TestCase
{
    public function test_a_definition_without_components_needs_no_minimum(): void
    {
        $this->assertNull(SaftMinimum::required(['tables' => [['name' => 't', 'fields' => [['name' => 'f', 'type' => 'text']]]], 'menus' => [['target' => ['type' => 'data', 'table' => 't', 'columns' => []]]]]));
    }

    public function test_automations_without_newer_components_stay_at_their_version(): void
    {
        $this->assertSame('0.18.0', SaftMinimum::required(['automations' => [['document' => $this->document()]]]));
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    #[DataProvider('components')]
    public function test_each_component_raises_saft_min_to_its_version(array $definition, string $feature, string $version): void
    {
        $this->assertContains($feature, SaftMinimum::features($definition));
        $this->assertSame($version, SaftMinimum::required($definition));
    }

    /** @return array<string, array{array<string, mixed>, string, string}> */
    public static function components(): array
    {
        $automation = static fn (array $document): array => ['automations' => [['document' => [...self::document(), ...$document]]]];
        $human = static fn (array $block): array => $automation(['steps' => [['id' => 'w', 'block' => 'repeat', 'steps' => [['id' => 'h', 'block' => 'human', ...$block]]]]]);

        return [
            'Benutzer-Feld' => [['tables' => [['fields' => [['type' => 'user']]]]], 'user_fields', '0.12.0'],
            'Einschränkung mit me()' => [['roles' => [['row_access' => [['view' => ['op' => '=', 'left' => ['field_key' => 'a'], 'right' => ['me' => 'personen']]]]]]], 'person_tables', '0.18.0'],
            'Start von Hand' => [$automation(['trigger' => ['on' => 'record', 'table' => 't', 'manual' => true]]), 'manual_start', '0.19.0'],
            'Parameter Person' => [$automation(['params' => [['name' => 'wer', 'type' => 'person']]]), 'person_param', '0.19.0'],
            'Auswahlliste' => [$automation(['params' => [['name' => 'stufe', 'type' => 'text', 'options' => ['a', 'b']]]]), 'param_options', '0.19.0'],
            'Auswahlliste eines Felds in einer Eingabe' => [$human(['kind' => 'input', 'fields' => [['name' => 's', 'type' => 'text', 'options_of' => 't.f']]]), 'param_options', '0.19.0'],
            'Person in einer Eingabe' => [$human(['kind' => 'input', 'fields' => [['name' => 'p', 'type' => 'person']]]), 'person_param', '0.19.0'],
            'Aufgabe bestätigen, verschachtelt' => [$human(['kind' => 'confirm']), 'confirm_task', '0.19.0'],
            'Datensatz einer Aufgabe' => [$human(['kind' => 'approve', 'record' => 'param(r)']), 'task_record', '0.19.0'],
            'Datensatz eines To-dos' => [$automation(['steps' => [['id' => 't', 'block' => 'command', 'command' => 'task.create', 'record' => '@neu']]]), 'task_record', '0.19.0'],
            'Gruppen' => [['automation_groups' => [['key' => 'g']]], 'automation_groups', '0.19.0'],
            'URL-Feld' => [['tables' => [['fields' => [['type' => 'url']]]]], 'url_fields', '0.20.0'],
            'Formular einer Ansicht' => [['menus' => [['target' => ['type' => 'data', 'table' => 't', 'columns' => [], 'form' => ['t.f'], 'read_only' => []]]]], 'view_form', '0.19.0'],
        ];
    }

    public function test_the_highest_version_wins_and_this_installation_understands_all_components(): void
    {
        $definition = ['tables' => [['fields' => [['type' => 'user']]]], 'automation_groups' => [['key' => 'g']]];

        $this->assertSame('0.19.0', SaftMinimum::required($definition));

        foreach (SaftMinimum::SINCE as $version) {
            $this->assertTrue(version_compare($version, SaftMinimum::understood(), '<='));
        }
    }

    /** @return array<string, mixed> */
    private static function document(): array
    {
        return [
            'format' => 'saft-process/1', 'kind' => 'process', 'key' => 'p',
            'trigger' => ['on' => 'manual'],
            'params' => [['name' => 'datum', 'type' => 'date']],
            'steps' => [['id' => 'h', 'block' => 'human', 'kind' => 'approve', 'to' => ['starter' => true]]],
        ];
    }
}
