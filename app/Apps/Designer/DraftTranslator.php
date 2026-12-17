<?php

declare(strict_types=1);

namespace App\Apps\Designer;

use App\Ai\AiConversation;
use App\Ai\AiPurpose;
use App\Ai\AiUsage;
use App\DynamicData\Assistant\TableProposalSchema;
use App\Models\User;
use App\Reports\Assistant\AssistantClient;
use App\Support\AppLocale;
use App\Support\Translations;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Übersetzt einen Entwurf des KI-App-Designers vor dem Erzeugen (B-107, Etappe 7): Im Gespräch entstehen Bezeichnungen
 * nur in der Sprache der Person (deutlich kürzere Antworten); hier gehen die fehlenden Sprachen einmal nach – App,
 * Tabellen, Felder, Auswahlwerte, Menüs und die Titel der gewünschten Auswertungen für ihre Menüeinträge (B-130). An
 * die KI geht nur eine Liste der Texte mit ihrer Art (gleiche Texte derselben Art einmal: eine Menügruppe „Unterricht“
 * heisst anders als die Tabelle „Unterricht“), in Teilen. Scheitert es, bleibt der Entwurf unübersetzt und ein Hinweis
 * nennt den Grund – erzeugt wird trotzdem.
 */
final class DraftTranslator
{
    /** Texte je Aufruf (damit keine Antwort an die Längengrenze stösst); in Tests kleiner. */
    public static int $chunk = 120;

    private const string INSTRUCTIONS = <<<'TXT'
        You translate the user interface labels of a business application (table names, field names, choices, menu
        entries, short descriptions). Respond only with JSON that matches the given schema: for every text its id and the
        translation into each target language. Keep the translations as short as the source, use the usual terms of
        business software in each language (e.g. "MWST" → "VAT", "TVA", "IVA"; "Beleg" → "Receipt", "Justificatif",
        "Giustificativo"), keep units, abbreviations in brackets and proper names, and never leave a translation empty.
        Each text comes with its kind. The same source text may need different translations depending on the kind: a
        menu group names an area of work (e.g. "Unterricht" → "Teaching"), a table names the records it holds
        (e.g. "Unterricht" → "Lessons"); a report is the title of an evaluation shown as a menu entry.
        TXT;

    /** Trenner zwischen Art und Text im Schlüssel einer Übersetzung. */
    private const string SEPARATOR = "\0";

    public function __construct(private readonly AssistantClient $client) {}

    /**
     * @param  array<string, mixed>  $definition  App-Definition saft-app/1
     * @param  list<string>  $reportTitles  Titel der gewünschten Auswertungen (Sprache der Person) für ihre Menüeinträge
     * @return array{definition: array<string, mixed>, warning: string|null, report_labels: array<string, array<string, string>>}
     */
    public function translate(User $user, array $definition, array $reportTitles = []): array
    {
        $locales = AppLocale::active();
        $texts = [];
        $this->walk($definition, $locales, static function (array $value, array $missing, string $kind) use (&$texts): array {
            $source = self::source($value);

            if ($source !== null) {
                $texts[self::key($kind, $source)] = true;
            }

            return $value;
        });

        $titles = array_values(array_unique(array_filter(array_map(static fn (string $title): string => trim($title), $reportTitles), static fn (string $title): bool => $title !== '')));

        foreach ($titles as $title) {
            $texts[self::key('report', $title)] = true;
        }

        if ($texts === []) {
            return ['definition' => $definition, 'warning' => null, 'report_labels' => []];
        }

        $translations = [];
        $warning = null;

        foreach (array_chunk(array_keys($texts), self::$chunk) as $chunk) {
            try {
                $translations = [...$translations, ...$this->ask($user, $chunk, $locales)];
            } catch (Throwable $e) {
                Log::warning('App-Designer: Übersetzung fehlgeschlagen', ['error' => $e->getMessage()]);
                $warning = __('app_designer.translation_failed', ['error' => $e->getMessage()]);

                break;
            }
        }

        $definition = $this->walk($definition, $locales, static function (array $value, array $missing, string $kind) use ($translations): array {
            $source = self::source($value);
            $key = $source === null ? null : self::key($kind, $source);

            foreach ($missing as $locale) {
                if ($key !== null && filled($translations[$key][$locale] ?? null)) {
                    $value[$locale] = (string) $translations[$key][$locale];
                }
            }

            return $value;
        });

        $reportLabels = [];

        foreach ($titles as $title) {
            $labels = array_filter($translations[self::key('report', $title)] ?? [], static fn (string $text): bool => filled($text));

            if ($labels !== []) {
                $reportLabels[$title] = $labels;
            }
        }

        return ['definition' => $definition, 'warning' => $warning, 'report_labels' => $reportLabels];
    }

    private static function key(string $kind, string $source): string
    {
        return $kind.self::SEPARATOR.$source;
    }

    /**
     * Eine Liste von Texten übersetzen.
     *
     * @param  list<string>  $texts  Schlüssel aus Art und Text
     * @param  list<string>  $locales
     * @return array<string, array<string, string>> Schlüssel => Sprache => Übersetzung
     */
    private function ask(User $user, array $texts, array $locales): array
    {
        $ids = [];
        $sent = [];

        foreach (array_values($texts) as $i => $key) {
            [$kind, $text] = explode(self::SEPARATOR, $key, 2);
            $ids['t'.($i + 1)] = $key;
            $sent['t'.($i + 1)] = ['kind' => $kind, 'text' => $text];
        }

        $schema = TableProposalSchema::object(['translations' => ['type' => 'array', 'items' => TableProposalSchema::object([
            'id' => ['type' => 'string'],
            ...array_fill_keys($locales, ['type' => 'string']),
        ])]]);
        $notes = array_filter(array_map(static fn (string $l): ?string => ($hint = AppLocale::aiHint($l)) === null ? null : "{$l}: {$hint}", $locales));
        $request = ['role' => 'user', 'content' => 'Target languages: '.implode(', ', $locales).". Fill the language a text is already written in with the text itself.\n"
            .($notes === [] ? '' : 'Language notes: '.implode('; ', $notes).".\n")
            .'Texts: '.json_encode($sent, JSON_UNESCAPED_UNICODE)];
        $conversation = new AiConversation($this->client->withPurpose(AiPurpose::AppDesigner));
        $answer = $conversation->ask([['type' => 'text', 'text' => self::INSTRUCTIONS]], [$request], $schema, static function (array $proposal) use ($ids, $locales): array {
            $given = collect((array) ($proposal['translations'] ?? []))->filter(static fn (mixed $row): bool => is_array($row))->keyBy('id');
            $missing = array_values(array_filter(array_keys($ids), static fn (string $id): bool => ! isset($given[$id])
                || collect($locales)->contains(static fn (string $l): bool => blank($given[$id][$l] ?? null))));

            return $missing === [] ? [] : ['Missing or empty translations for: '.implode(', ', array_slice($missing, 0, 20))];
        });

        AiUsage::log($user, 'apps', __('app_designer.translation_log', ['count' => count($ids)]), $answer['status'], $conversation->usage, $conversation->model(), $answer['status'] === AiConversation::OK ? null : implode('; ', $answer['errors']));

        if ($answer['status'] !== AiConversation::OK) {
            throw new \RuntimeException($answer['errors'] !== [] ? implode('; ', $answer['errors']) : __('assistant.errors.refused'));
        }

        $result = [];

        foreach ((array) $answer['proposal']['translations'] as $row) {
            if (is_array($row) && isset($ids[$row['id'] ?? ''])) {
                $result[$ids[$row['id']]] = array_map('strval', array_intersect_key($row, array_flip($locales)));
            }
        }

        return $result;
    }

    /**
     * Alle übersetzbaren Texte der Definition (Bezeichnungen je Sprache), denen Sprachen fehlen.
     *
     * @param  array<string, mixed>  $definition
     * @param  list<string>  $locales
     * @param  callable(array<string, string>, list<string>, string): array<string, string>  $visit  Wert, fehlende Sprachen, Art
     * @return array<string, mixed>
     */
    private function walk(array $definition, array $locales, callable $visit): array
    {
        $apply = static function (mixed $value, string $kind) use ($locales, $visit): mixed {
            // Eine Übersetzung erkennt man an der Form der Schlüssel, nicht an der Sprachliste (Nr. 36): Texte in
            // unbekannten Sprachen bleiben und dienen als Quelle; übersetzt wird nur in die aktiven.
            if (! is_array($value) || array_filter(array_keys($value), static fn (mixed $key): bool => ! Translations::isLocaleKey($key)) !== [] || self::source($value) === null) {
                return $value;
            }

            $missing = array_values(array_filter($locales, static fn (string $l): bool => blank($value[$l] ?? null)));

            return $missing === [] ? $value : $visit($value, $missing, $kind);
        };

        foreach (['name', 'description'] as $key) {
            $definition['app'][$key] = $apply($definition['app'][$key] ?? null, 'app '.$key);
        }

        foreach ((array) ($definition['tables'] ?? []) as $t => $table) {
            foreach (['label', 'description'] as $key) {
                $definition['tables'][$t][$key] = $apply($table[$key] ?? null, $key === 'label' ? 'table' : 'table description');
            }

            foreach ((array) $table['fields'] as $f => $field) {
                $definition['tables'][$t]['fields'][$f]['label'] = $apply($field['label'] ?? null, 'field');
                $definition['tables'][$t]['fields'][$f]['description'] = $apply($field['description'] ?? null, 'field description');

                foreach ((array) ($field['options']['options'] ?? []) as $o => $option) {
                    if (is_array($option)) {
                        $definition['tables'][$t]['fields'][$f]['options']['options'][$o]['label'] = $apply($option['label'] ?? null, 'choice');
                    }
                }
            }
        }

        foreach ((array) ($definition['menus'] ?? []) as $m => $menu) {
            $definition['menus'][$m]['label'] = $apply($menu['label'] ?? null, self::menuKind($menu));
        }

        // Gruppen der Läufe und Prozesse (P6b.3a): nur, wenn der Teil mitkommt.
        foreach ((array) ($definition['automation_groups'] ?? []) as $g => $group) {
            $definition['automation_groups'][$g]['name'] = $apply($group['name'] ?? null, 'automation group');
            $definition['automation_groups'][$g]['description'] = $apply($group['description'] ?? null, 'automation group description');
        }

        // Beschreibung einer Musterkopie aus „App gestalten“ (P6b.3a; der Name kommt je Sprache aus dem Muster), Name
        // und Beschreibung einer Regel, eines Laufs oder Prozesses aus Worten (P6b.3b).
        foreach ((array) ($definition['automations'] ?? []) as $i => $automation) {
            if (array_key_exists('label', (array) $automation)) {
                $definition['automations'][$i]['label'] = $apply($automation['label'], 'process name');
            }

            if (array_key_exists('description', (array) $automation)) {
                $definition['automations'][$i]['description'] = $apply($automation['description'], 'process description');
            }
        }

        return $definition;
    }

    /** Art eines Menüeintrags: Gruppe (ohne Ziel) oder Eintrag. */
    private static function menuKind(mixed $menu): string
    {
        $target = is_array($menu) ? (array) ($menu['target'] ?? []) : [];

        return in_array($target['type'] ?? 'group', ['group', null], true) ? 'menu group' : 'menu entry';
    }

    /** Der vorhandene Text (erste nicht leere Sprache), null wenn keiner. */
    private static function source(array $value): ?string
    {
        foreach ($value as $text) {
            if (filled($text)) {
                return trim((string) $text);
            }
        }

        return null;
    }
}
