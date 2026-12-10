<?php

declare(strict_types=1);

namespace Tests\Feature\Apps;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\ProcessFormProfile;
use App\Apps\Concept\AppConcepts;
use App\Apps\Concept\ConceptImporter;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\AssistantSession;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Fachkonzept je App (B-051 P6b.1a, APPS.md §7.1.2): Fassungen, Recht `assistant.design` der App, Umwandlung von Text und
 * Word in Markdown, Obergrenze, Übergang von der Sitzung an die neue App und als Wissensquelle im Modus Gestalten.
 */
class AppConceptTest extends DynamicDataTestCase
{
    private App $target;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->target = App::query()->orderBy('id')->firstOrFail();
    }

    public function test_only_the_design_right_of_the_app_reads_and_replaces_the_concept(): void
    {
        $designer = $this->personWith(['assistant.design'], $this->target);
        $concepts = app(AppConcepts::class);

        $first = $concepts->store($designer, "# Vereinsverwaltung\n\nMitglieder mit Beiträgen.", $this->target);
        $second = $concepts->store($designer, "# Vereinsverwaltung\n\nMitglieder, Beiträge und Anlässe.", $this->target);

        $this->assertSame([1, 2], [$first->version, $second->version]);
        $this->assertSame($second->id, $concepts->current($this->target)?->id, 'Ersetzen legt eine neue Fassung an.');
        $this->assertSame([2, 1], $concepts->versions($this->target)->pluck('version')->all(), 'Die vorherige bleibt lesbar.');

        $other = App::query()->create(['name' => ['de' => 'Andere'], 'prefix' => 'andere', 'sort_order' => 2]);
        $this->assertFalse($concepts->canEdit($designer, $other), 'Das Recht gilt nur in seiner App.');
        $this->assertFalse($concepts->canEdit($this->personWith(['assistant.data'], $this->target, 'daten'), $this->target));

        $this->expectException(BusinessRuleException::class);
        $concepts->store($designer, 'Fremd', $other);
    }

    public function test_empty_and_too_long_concepts_are_rejected_and_the_original_file_is_kept(): void
    {
        $designer = $this->personWith(['assistant.design'], $this->target);
        $concepts = app(AppConcepts::class);

        foreach (['  ', str_repeat('a', AppConcepts::MAX_CHARS + 1)] as $content) {
            try {
                $concepts->store($designer, $content, $this->target);
                $this->fail('Abgelehnt erwartet.');
            } catch (BusinessRuleException) {
            }
        }

        $file = tempnam(sys_get_temp_dir(), 'concept');
        file_put_contents($file, "\xEF\xBB\xBF# Konzept\r\n\r\n\r\n\r\nText");
        $text = app(ConceptImporter::class)->toMarkdown($file, 'konzept.md');
        $this->assertSame("# Konzept\n\nText", $text, 'BOM und Zeilenenden bereinigt, leere Zeilen zusammengefasst.');

        $concept = $concepts->store($designer, $text, $this->target, sourcePath: $file, sourceName: 'konzept.md');
        $this->assertSame('konzept.md', $concept->source_name);
        Storage::disk('local')->assertExists((string) $concept->source_path);
        $this->assertStringStartsWith(AppConcepts::DIRECTORY.'/', (string) $concept->source_path);
        unlink($file);
    }

    public function test_a_word_file_becomes_markdown_with_headings_lists_and_tables(): void
    {
        $word = new PhpWord;
        $word->addTitleStyle(1, ['bold' => true]);
        $word->addTitleStyle(2, ['bold' => true]);
        $section = $word->addSection();
        $section->addTitle('Musikschule', 1);
        $section->addText('Kurse für Kinder und Erwachsene.');
        $section->addTitle('Tarife', 2);
        $section->addListItem('Semestertarif je Kursart');
        $table = $section->addTable();
        $table->addRow();
        $table->addCell()->addText('Kursart');
        $table->addCell()->addText('Tarif');
        $table->addRow();
        $table->addCell()->addText('Gitarre');
        $table->addCell()->addText('480');
        $file = tempnam(sys_get_temp_dir(), 'concept').'.docx';
        IOFactory::createWriter($word, 'Word2007')->save($file);

        $markdown = app(ConceptImporter::class)->toMarkdown($file, 'Konzept.docx');
        unlink($file);

        $this->assertStringContainsString('# Musikschule', $markdown);
        $this->assertStringContainsString('## Tarife', $markdown);
        $this->assertStringContainsString('Kurse für Kinder und Erwachsene.', $markdown);
        $this->assertStringContainsString('- Semestertarif je Kursart', $markdown);
        $this->assertStringContainsString("| Kursart | Tarif |\n| --- | --- |\n| Gitarre | 480 |", $markdown);

        $this->expectException(BusinessRuleException::class);
        app(ConceptImporter::class)->toMarkdown(__FILE__, 'konzept.pdf');
    }

    public function test_the_concept_of_a_new_app_moves_from_the_session_to_the_app_and_reaches_the_design_mode(): void
    {
        $admin = $this->personWith(['apps.design']);
        $session = AssistantSession::query()->create(['user_id' => $admin->id, 'app_id' => null, 'mode' => AgentMode::Design->value, 'context' => ['assistant' => 'app_model', 'subject' => null], 'title' => 'Neu', 'language' => 'de']);
        $concepts = app(AppConcepts::class);

        $this->assertFalse($concepts->canEdit($this->personWith([], null, 'ohne'), null, $session), 'Nur die Person der Sitzung.');
        $concepts->store($admin, 'Ein Verein mit Mitgliedern.', null, $session);
        $this->assertSame('Ein Verein mit Mitgliedern.', $concepts->current(null, $session)?->content);

        $concepts->transfer($session, $this->target);
        $this->assertNull($concepts->current(null, $session));
        $this->assertSame('Ein Verein mit Mitgliedern.', $concepts->current($this->target)?->content);

        // Wissensquelle im Modus Gestalten: der Assistent für Läufe bekommt es im gecachten Block der App.
        $context = new AgentContext($admin, $this->target->id, AgentMode::Design, ['assistant' => ProcessFormProfile::ASSISTANT]);
        $blocks = app(ProcessFormProfile::class)->system($context);
        $appBlock = collect($blocks)->first(static fn (array $block): bool => str_starts_with($block['text'], 'The app: '));
        $this->assertNotNull($appBlock);
        $this->assertStringContainsString('Business concept of the app (version 1;', $appBlock['text']);
        $this->assertStringContainsString('Ein Verein mit Mitgliedern.', $appBlock['text']);
        $this->assertLessThanOrEqual(3, collect($blocks)->where('cache', true)->count(), 'Höchstens drei gecachte Blöcke neben den Werkzeugen.');
    }

    /** @param  list<string>  $permissions */
    private function personWith(array $permissions, ?App $app = null, string $role = 'gestalten'): User
    {
        $user = User::factory()->create(['current_app_id' => $app?->id]);

        if ($app === null) {
            $user->givePermissionTo($permissions);

            return $user;
        }

        $role = Role::query()->create(['name' => $role, 'guard_name' => 'web', 'app_id' => $app->id]);
        $role->givePermissionTo($permissions);
        $user->assignRole($role);

        return $user;
    }
}
