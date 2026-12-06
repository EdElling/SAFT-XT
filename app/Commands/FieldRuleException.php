<?php

declare(strict_types=1);

namespace App\Commands;

use App\Exceptions\BusinessRuleException;

/**
 * Fachlicher Fehler an einem Feld (Prüfregel, Pflichtfeld, unbekanntes Feld): Code und Feldname für Protokoll und
 * Modell (Nr. 53, PROCESSES.md Frage 24), die Meldung für die Person.
 */
final class FieldRuleException extends BusinessRuleException
{
    public function __construct(string $message, string $errorCode, public readonly string $field)
    {
        parent::__construct($message, $errorCode);
    }
}
