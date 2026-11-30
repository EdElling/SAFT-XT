<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DynamicData\Formula\Parser;
use App\DynamicData\Formula\Printer;
use Tests\TestCase;

/** Pfade über mehrere Ebenen im Parser (B-020 Z2a); welcher Kontext sie erlaubt, entscheidet der Analyzer. */
class FormulaParserPathTest extends TestCase
{
    public function test_paths_have_any_number_of_parts(): void
    {
        $tree = (new Parser)->parse('kurs.lehrperson.benutzer = user()');

        $this->assertSame(['kurs', 'lehrperson', 'benutzer'], $tree['left']['path']);
        $this->assertSame(1, $tree['left']['pos']);
        $this->assertSame('kurs.lehrperson.benutzer = user()', Printer::print($tree));
        $this->assertSame(['positionen', 'betrag'], (new Parser)->parse('sum(positionen.betrag)')['args'][0]['path']);
    }

    public function test_a_dot_needs_a_name(): void
    {
        $this->expectExceptionMessage(__('tables.formula.errors.at', ['position' => 6, 'message' => __('tables.formula.errors.field_expected')]));
        (new Parser)->parse('kurs.(1)');
    }
}
