<?php

declare(strict_types=1);

namespace App\Ai;

use App\Reports\Assistant\AssistantClient;
use JsonException;

/**
 * Eine Anfrage an das Modell mit strenger JSON-Antwort und höchstens einer Korrekturrunde: Die Prüfung des Aufrufers
 * liefert Fehler, die einmal mit der Bitte um Korrektur zurückgehen.
 */
final class AiConversation
{
    public const string OK = 'ok';

    public const string QUESTION = 'question';

    public const string REFUSED = 'refused';

    public const string INVALID = 'invalid';

    /**
     * Anweisung für Rückfragen mit Antworten (B-252), gleich in allen Formular-Assistenten mit fester Antwortform: Die
     * Antworten werden Knöpfe im Andockfenster.
     */
    public const string OPTIONS_INSTRUCTION = 'With kind "question", put up to four short answers (each a few words) in '
        .'"options", the first being your suggestion; the user picks one by a button. Offer them whenever there are '
        .'several sensible ways – never write "(a) … or (b) …" into the question. Leave options empty when there is '
        .'only one way to confirm or the question needs a free answer; with any other kind leave options empty.';

    /** Höchstens so viele Antworten einer Rückfrage werden Knöpfe (B-252). */
    public const int MAX_OPTIONS = 4;

    /** Antwort an der Längengrenze abgebrochen: keine Korrekturrunde (sie würde wieder zu lang). */
    public const string TRUNCATED = 'truncated';

    /** @var array{in: int, out: int, cache: int} */
    public array $usage = ['in' => 0, 'out' => 0, 'cache' => 0];

    public function __construct(private readonly AssistantClient $client) {}

    public function model(): string
    {
        return $this->client->model();
    }

    /**
     * @param  list<array<string, mixed>>  $system
     * @param  list<array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $schema
     * @param  callable(array<string, mixed>): list<string>  $check  Fehler des Vorschlags (leer = gültig)
     * @return array{status: string, proposal: array<string, mixed>, history: list<array{role: string, content: string}>, question: ?string, options: list<string>, errors: list<string>}
     */
    public function ask(array $system, array $messages, array $schema, callable $check, bool $strict = true): array
    {
        $errors = [];

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $reply = $this->client->complete($system, $messages, $schema, $strict);
            $this->usage['in'] += $reply->inputTokens + $reply->cacheReadTokens + $reply->cacheWriteTokens;
            $this->usage['out'] += $reply->outputTokens;
            $this->usage['cache'] += $reply->cacheReadTokens;

            if ($reply->refused() || $reply->text === null) {
                return ['status' => self::REFUSED, 'proposal' => [], 'history' => $messages, 'question' => null, 'options' => [], 'errors' => []];
            }

            if ($reply->truncated()) {
                return ['status' => self::TRUNCATED, 'proposal' => [], 'history' => $messages, 'question' => null, 'options' => [], 'errors' => [__('assistant.errors.truncated')]];
            }

            try {
                $proposal = (array) json_decode($reply->text, true, 64, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $proposal = [];
            }

            $history = [...$messages, ['role' => 'assistant', 'content' => $reply->text]];

            if (($proposal['kind'] ?? null) === 'question' && filled($proposal['question'] ?? null)) {
                return ['status' => self::QUESTION, 'proposal' => $proposal, 'history' => $history, 'question' => (string) $proposal['question'], 'options' => self::options($proposal['options'] ?? []), 'errors' => []];
            }

            $errors = $check($proposal);

            if ($errors === []) {
                return ['status' => self::OK, 'proposal' => $proposal, 'history' => $history, 'question' => null, 'options' => [], 'errors' => []];
            }

            $messages = [...$history, ['role' => 'user', 'content' => "The proposal is not valid:\n- ".implode("\n- ", $errors)."\nCorrect it."]];
        }

        return ['status' => self::INVALID, 'proposal' => [], 'history' => $messages, 'question' => null, 'options' => [], 'errors' => $errors];
    }

    /**
     * Antworten einer Rückfrage (B-252): kurze Texte ohne leere und doppelte, höchstens MAX_OPTIONS; die erste ist der
     * Vorschlag des Modells. Leer = keine Auswahl, die Oberfläche zeigt dann „Ja, so machen“.
     *
     * @return list<string>
     */
    public static function options(mixed $options): array
    {
        $texts = array_map(static fn (mixed $o): string => is_scalar($o) ? mb_substr(trim((string) $o), 0, 80) : '', (array) $options);

        return array_slice(array_values(array_unique(array_filter($texts, static fn (string $o): bool => $o !== ''))), 0, self::MAX_OPTIONS);
    }
}
