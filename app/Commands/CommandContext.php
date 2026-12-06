<?php

declare(strict_types=1);

namespace App\Commands;

use App\Apps\CurrentApp;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Wer einen Befehl ausführt und woher der Aufruf kommt (ARCHITECTURE Nr. 47, 49, 56). Bis P1a.2 handelt immer die
 * angemeldete Person mit ihren Tabellen- und Zeilenrechten; der Akteur „deklarierte Wirkung“ gespeicherter
 * Definitionen kommt mit den Läufen.
 */
final readonly class CommandContext
{
    /** Herkunft: Aufruf aus einem Plugin über Saft::command(). */
    public const string ORIGIN_PLUGIN = 'plugin';

    /** Herkunft: Aufruf aus SAFT selbst (Oberfläche, Tests). */
    public const string ORIGIN_PERSON = 'person';

    public function __construct(
        public ?User $user,
        public ?int $appId,
        public string $origin,
        public CarbonImmutable $moment,
    ) {}

    /** Im Namen der angemeldeten Person in ihrer aktuellen App. */
    public static function person(string $origin = self::ORIGIN_PERSON): self
    {
        $user = auth()->user();
        $user = $user instanceof User ? $user : null;

        return new self($user, app(CurrentApp::class)->id($user), $origin, CarbonImmutable::now());
    }
}
