<?php

declare(strict_types=1);

namespace App\Ai\FormAssistant;

/**
 * Ergebnis einer Runde eines Formular-Assistenten (Auswertung, Tabelle, Dokumentvorlage; B-211): was der Chat zeigt
 * und was als Verlauf an das Modell zurückgeht. Den Vorschlag hat die Seite beim Erzeugen schon übernommen
 * ($applied) oder hält ihn zum Übernehmen bereit ($pending).
 */
final readonly class FormAssistantTurn
{
    public const string PROPOSAL = 'proposal';

    public const string QUESTION = 'question';

    public const string ERROR = 'error';

    /**
     * @param  list<array{role: string, content: string}>|null  $history  neuer Verlauf für das Modell; null = unverändert
     * @param  list<string>  $lines  Zeilen der Vorschau unter der Antwort
     * @param  bool  $applied  Vorschlag steht im Editor; „Rückgängig“ stellt den Stand davor her
     * @param  array<string, mixed>|null  $pending  Vorschlag, der auf „Übernehmen“ wartet (Tabelle anpassen)
     * @param  list<string>  $options  Antworten einer Rückfrage als Knöpfe (B-252); die erste ist der Vorschlag
     */
    public function __construct(
        public string $status,
        public string $text,
        public ?array $history = null,
        public array $lines = [],
        public bool $applied = false,
        public ?array $pending = null,
        public array $options = [],
    ) {}

    public static function error(string $text): self
    {
        return new self(self::ERROR, $text);
    }
}
