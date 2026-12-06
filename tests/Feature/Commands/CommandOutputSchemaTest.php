<?php

declare(strict_types=1);

namespace Tests\Feature\Commands;

use App\Commands\CommandRegistry;
use App\Commands\DataLevel;
use App\Commands\Effect;
use App\Commands\ModelView;
use App\Commands\Schema\SchemaValidator;
use Tests\TestCase;

/**
 * Vertrag jedes Befehls im Register (ARCHITECTURE Nr. 47, 53, 55): Schemata in der unterstützten Teilmenge, Datenstufe
 * an jeder Eigenschaft des Ausgabeschemas (auch in Listen und offenen Objekten), Datenstufe des Befehls = kleinste
 * Stufe im Ausgabeschema, Schlüssel „familie.name“, Texte in allen Sprachen.
 */
class CommandOutputSchemaTest extends TestCase
{
    public function test_every_command_declares_a_data_level_for_every_output_property(): void
    {
        $commands = app(CommandRegistry::class)->all();
        $validator = new SchemaValidator;

        $this->assertNotEmpty($commands);

        foreach ($commands as $key => $command) {
            $this->assertMatchesRegularExpression('/^[a-z]+(\.[a-z_]+)?$/', $key);
            $this->assertSame([], $validator->schemaErrors($command->inputSchema()), "{$key}: Eingabeschema");
            $this->assertSame([], $validator->schemaErrors($command->outputSchema()), "{$key}: Ausgabeschema");
            $this->assertSame('object', $command->inputSchema()['type'] ?? null, "{$key}: Eingabe ist ein Objekt");

            // Projektor (Nr. 61): x-count nur an ganzen Zahlen; wer Anzahlen oder Feldwerte liefert, nennt die Tabelle.
            $flags = self::flags($command->outputSchema(), '$');

            foreach ($flags['count'] as $path => $types) {
                $this->assertContains('integer', $types, "{$key}: x-count an {$path} ist keine ganze Zahl");
            }

            if ($flags['count'] !== [] || $flags['value'] !== []) {
                $this->assertContains('table', $command->outputSchema()['required'] ?? [], "{$key}: Ausgabe mit Anzahlen nennt die Tabelle");
                $this->assertSame(0, $command->outputSchema()['properties']['table'][DataLevel::KEYWORD] ?? null, "{$key}: Tabelle auf Stufe 0");
            }

            $levels = self::levels($command->outputSchema(), '$', $missing);
            $this->assertSame([], $missing, "{$key}: Eigenschaften ohne Datenstufe");
            $this->assertNotEmpty($levels, "{$key}: Ausgabe ohne Eigenschaften");
            $this->assertSame(min($levels), $command->dataLevel()->value, "{$key}: Datenstufe des Befehls ist die kleinste im Ausgabeschema");

            foreach (['de', 'en', 'fr', 'it'] as $locale) {
                app()->setLocale($locale);
                $this->assertStringStartsNotWith('commands.', $command->label(), "{$key}: Bezeichnung in {$locale}");
            }

            if ($command->effect() === Effect::Read) {
                $this->assertSame('none', $command->undo()->value, "{$key}: Lesen hat nichts zurückzunehmen");
            }
        }
    }

    /**
     * Pfade mit x-count (und ihren Typen) bzw. x-field-value.
     *
     * @param  array<string, mixed>  $schema
     * @return array{count: array<string, list<string>>, value: list<string>}
     */
    private static function flags(array $schema, string $path): array
    {
        $found = ['count' => [], 'value' => []];

        if (($schema[ModelView::COUNT] ?? false) === true) {
            $found['count'][$path] = array_map('strval', (array) ($schema['type'] ?? []));
        }

        if (($schema[ModelView::FIELD_VALUE] ?? false) === true) {
            $found['value'][] = $path;
        }

        $children = [];

        foreach ((array) ($schema['properties'] ?? []) as $name => $property) {
            $children["{$path}.{$name}"] = (array) $property;
        }

        foreach (['items' => '[]', 'additionalProperties' => '.*'] as $keyword => $suffix) {
            if (isset($schema[$keyword]) && is_array($schema[$keyword])) {
                $children[$path.$suffix] = $schema[$keyword];
            }
        }

        foreach ($children as $childPath => $child) {
            $inner = self::flags($child, $childPath);
            $found = ['count' => [...$found['count'], ...$inner['count']], 'value' => [...$found['value'], ...$inner['value']]];
        }

        return $found;
    }

    /**
     * Datenstufen aller Eigenschaften unterhalb der Wurzel; ohne Angabe in $missing.
     *
     * @param  array<string, mixed>  $schema
     * @param  list<string>|null  $missing
     * @return list<int>
     */
    private static function levels(array $schema, string $path, ?array &$missing): array
    {
        $missing ??= [];
        $levels = [];
        $children = [];

        foreach ((array) ($schema['properties'] ?? []) as $name => $property) {
            $children["{$path}.{$name}"] = (array) $property;
        }

        foreach (['items' => '[]', 'additionalProperties' => '.*'] as $keyword => $suffix) {
            if (isset($schema[$keyword]) && is_array($schema[$keyword])) {
                $children[$path.$suffix] = $schema[$keyword];
            }
        }

        foreach ($children as $childPath => $child) {
            if (! isset($child[DataLevel::KEYWORD])) {
                $missing[] = $childPath;
            } else {
                $levels[] = (int) $child[DataLevel::KEYWORD];
            }

            $levels = [...$levels, ...self::levels($child, $childPath, $missing)];
        }

        return $levels;
    }
}
