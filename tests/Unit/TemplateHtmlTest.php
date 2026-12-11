<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Documents\Templates\TemplateHtml;
use PHPUnit\Framework\TestCase;

/** HTML einer Vorlage einrücken wie die Grundgerüste (B-260): Gerüst über Zeilen, Inhalt unverändert. */
final class TemplateHtmlTest extends TestCase
{
    public function test_tables_sections_and_headings_are_laid_out_like_the_skeletons(): void
    {
        $html = "<h1>Titel {{nr}}</h1><p>Text <b>fett</b>, {{a | Datum}}</p><h2 style='x'>Teil</h2>"
            ."<table class='positionen'><thead><tr><th>A</th></tr></thead><tbody>{{#pos}}<tr><td>{{a}}<br><em>{{b}}</em></td></tr>{{/pos}}</tbody></table>";

        $this->assertSame(implode("\n", [
            '<h1>Titel {{nr}}</h1>',
            '<p>Text <b>fett</b>, {{a | Datum}}</p>',
            '',
            "<h2 style='x'>Teil</h2>",
            "<table class='positionen'>",
            '    <thead>',
            '        <tr><th>A</th></tr>',
            '    </thead>',
            '    <tbody>',
            '        {{#pos}}',
            '            <tr><td>{{a}}<br><em>{{b}}</em></td></tr>',
            '        {{/pos}}',
            '    </tbody>',
            '</table>',
        ])."\n", TemplateHtml::format($html));
    }

    public function test_a_wrapping_div_and_lists_become_a_frame_and_text_inside_stays(): void
    {
        $this->assertSame(implode("\n", [
            '<div class="seite">',
            '    Hallo {{name}}',
            '    <ul>',
            '        <li>eins <i>kursiv</i></li>',
            '    </ul>',
            '    {{^leer}}',
            '        <p>nichts</p>',
            '    {{/leer}}',
            '    <hr>',
            '</div>',
        ])."\n", TemplateHtml::format('<div class="seite">Hallo {{name}}<ul><li>eins <i>kursiv</i></li></ul>{{^leer}}<p>nichts</p>{{/leer}}<hr></div>'));
    }

    public function test_preformatted_parts_stay_literal_and_formatting_twice_changes_nothing(): void
    {
        $html = "<style>\n  .a { color: red }\n</style><pre>a  b\n c</pre><p>x</p>";
        $formatted = TemplateHtml::format($html);

        $this->assertSame("<style>\n  .a { color: red }\n</style>\n<pre>a  b\n c</pre>\n<p>x</p>\n", $formatted);
        $this->assertSame($formatted, TemplateHtml::format($formatted));
    }
}
