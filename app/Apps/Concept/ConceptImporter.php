<?php

declare(strict_types=1);

namespace App\Apps\Concept;

use App\Exceptions\BusinessRuleException;
use PhpOffice\PhpWord\Element\AbstractContainer;
use PhpOffice\PhpWord\Element\AbstractElement;
use PhpOffice\PhpWord\Element\Link;
use PhpOffice\PhpWord\Element\ListItem;
use PhpOffice\PhpWord\Element\ListItemRun;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\Element\TextBreak;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\Element\Title;
use PhpOffice\PhpWord\IOFactory;
use Throwable;

/**
 * Wandelt eine Datei des Fachkonzepts einmal in Markdown (APPS.md §7.1.2): Markdown und Text direkt, Word über PhpWord
 * (Überschriften, Absätze, Aufzählungen, Tabellen). PDF nicht (Entscheid 10.12.2026); die Person prüft das Ergebnis,
 * bevor es gespeichert wird.
 */
final class ConceptImporter
{
    /** @var list<string> */
    public const array EXTENSIONS = ['md', 'markdown', 'txt', 'docx'];

    /** @throws BusinessRuleException bei unbekannter Endung oder unlesbarer Datei */
    public function toMarkdown(string $path, string $name): string
    {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        $text = match ($extension) {
            'md', 'markdown', 'txt' => $this->plain($path),
            'docx' => $this->word($path),
            default => throw new BusinessRuleException(__('app_concepts.errors.type', ['types' => implode(', ', self::EXTENSIONS)])),
        };

        $text = trim(preg_replace("/\n{3,}/", "\n\n", str_replace(["\r\n", "\r"], "\n", $text)) ?? $text);

        if ($text === '') {
            throw new BusinessRuleException(__('app_concepts.errors.empty_file'));
        }

        return $text;
    }

    private function plain(string $path): string
    {
        $content = @file_get_contents($path);

        if ($content === false) {
            throw new BusinessRuleException(__('app_concepts.errors.unreadable'));
        }

        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        return $content;
    }

    private function word(string $path): string
    {
        try {
            $document = IOFactory::load($path, 'Word2007');
        } catch (Throwable) {
            throw new BusinessRuleException(__('app_concepts.errors.unreadable'));
        }

        $blocks = [];

        foreach ($document->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                $block = $this->block($element);

                if ($block !== '') {
                    $blocks[] = $block;
                }
            }
        }

        return implode("\n\n", $blocks);
    }

    private function block(AbstractElement $element): string
    {
        return match (true) {
            $element instanceof Title => (int) $element->getDepth() < 1
                ? '# '.$this->inline($element->getText())
                : str_repeat('#', min(6, (int) $element->getDepth())).' '.$this->inline($element->getText()),
            $element instanceof ListItem => str_repeat('  ', max(0, (int) $element->getDepth())).'- '.$this->inline($element->getTextObject()),
            $element instanceof ListItemRun => str_repeat('  ', max(0, (int) $element->getDepth())).'- '.$this->inline($element),
            $element instanceof Table => $this->table($element),
            default => $this->inline($element),
        };
    }

    private function inline(mixed $element): string
    {
        return trim(match (true) {
            is_string($element) => $element,
            $element instanceof Text => (string) $element->getText(),
            $element instanceof Link => (string) $element->getText(),
            $element instanceof TextBreak => "\n",
            $element instanceof TextRun, $element instanceof AbstractContainer => implode('', array_map(fn (AbstractElement $child): string => $child instanceof TextBreak ? "\n" : $this->inline($child).($child instanceof Text ? '' : ' '), $element->getElements())),
            default => '',
        });
    }

    private function table(Table $table): string
    {
        $rows = [];

        foreach ($table->getRows() as $index => $row) {
            $cells = array_map(fn ($cell): string => str_replace(['|', "\n"], ['\\|', ' '], $this->inline($cell)), $row->getCells());
            $rows[] = '| '.implode(' | ', $cells).' |';

            if ($index === 0) {
                $rows[] = '|'.str_repeat(' --- |', count($cells));
            }
        }

        return implode("\n", $rows);
    }
}
