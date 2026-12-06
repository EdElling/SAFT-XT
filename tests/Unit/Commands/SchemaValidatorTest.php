<?php

declare(strict_types=1);

namespace Tests\Unit\Commands;

use App\Commands\Schema\SchemaValidator;
use Tests\TestCase;

/** Eigener Prüfer für die Teilmenge von JSON-Schema der Befehle (B-142 P1a.1, ARCHITECTURE Nr. 47). */
class SchemaValidatorTest extends TestCase
{
    /** @var array<string, mixed> */
    private const array SCHEMA = [
        'type' => 'object',
        'required' => ['table'],
        'additionalProperties' => false,
        'properties' => [
            'table' => ['type' => 'string', 'minLength' => 1],
            'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 200, 'default' => 50],
            'id' => ['type' => ['integer', 'string']],
            'sort' => [
                'type' => 'array', 'maxItems' => 2, 'default' => [],
                'items' => ['type' => 'object', 'required' => ['field'], 'properties' => ['field' => ['type' => 'string'], 'direction' => ['enum' => ['asc', 'desc']]]],
            ],
            'counts' => ['type' => 'object', 'additionalProperties' => ['type' => 'integer']],
        ],
    ];

    private function errors(mixed $value): array
    {
        app()->setLocale('de');

        return (new SchemaValidator)->validate(self::SCHEMA, $value);
    }

    public function test_a_valid_value_has_no_errors(): void
    {
        $this->assertSame([], $this->errors(['table' => 'kunden', 'limit' => 10, 'id' => 'A-1', 'sort' => [['field' => 'firma', 'direction' => 'desc']], 'counts' => ['ost' => 2]]));
        $this->assertSame([], $this->errors(['table' => 'kunden', 'id' => 7, 'counts' => []]));
    }

    public function test_each_violation_names_its_path(): void
    {
        $this->assertSame(['$.table: fehlt'], $this->errors([]));
        $this->assertSame(['$.table: mindestens 1 Zeichen'], $this->errors(['table' => '']));
        $this->assertSame(['$.limit: höchstens 200'], $this->errors(['table' => 't', 'limit' => 500]));
        $this->assertSame(['$.limit: erwartet integer'], $this->errors(['table' => 't', 'limit' => '5']));
        $this->assertSame(['$.id: erwartet integer|string'], $this->errors(['table' => 't', 'id' => 1.5]));
        $this->assertSame(['$.extra: unbekannte Angabe'], $this->errors(['table' => 't', 'extra' => 1]));
        $this->assertSame(['$.sort: höchstens 2 Einträge'], $this->errors(['table' => 't', 'sort' => [['field' => 'a'], ['field' => 'b'], ['field' => 'c']]]));
        $this->assertSame(['$.sort[0].field: fehlt', '$.sort[1].direction: erlaubt sind "asc", "desc"'], $this->errors(['table' => 't', 'sort' => [[], ['field' => 'a', 'direction' => 'up']]]));
        $this->assertSame(['$.counts.ost: erwartet integer'], $this->errors(['table' => 't', 'counts' => ['ost' => 'zwei']]));
        $this->assertSame(['$: erwartet object'], $this->errors(['kunden']));
    }

    public function test_defaults_fill_missing_properties_only(): void
    {
        $this->assertSame(['table' => 't', 'limit' => 5, 'sort' => []], (new SchemaValidator)->withDefaults(self::SCHEMA, ['table' => 't', 'limit' => 5]));
    }

    public function test_the_schema_itself_may_only_use_the_supported_subset(): void
    {
        $validator = new SchemaValidator;

        $this->assertSame([], $validator->schemaErrors(self::SCHEMA));
        $this->assertSame([
            '$.name: Schlüsselwort pattern wird nicht unterstützt',
            '$.when: Typ date wird nicht unterstützt',
            '$.rows[]: Datenstufe muss 0 bis 3 sein',
        ], $validator->schemaErrors(['type' => 'object', 'properties' => [
            'name' => ['type' => 'string', 'pattern' => '^a'],
            'when' => ['type' => 'date'],
            'rows' => ['type' => 'array', 'items' => ['x-data-level' => 4]],
        ]]));
    }
}
