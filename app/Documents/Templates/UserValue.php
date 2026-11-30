<?php

declare(strict_types=1);

namespace App\Documents\Templates;

use App\DynamicData\UserNames;
use App\Models\User;
use ArrayAccess;
use Stringable;

/**
 * Ein Benutzer-Feld in einer Vorlage (B-020 Z1b-c): {{feld}} ergibt den Namen wie in der Oberfläche (auch „gelöschter
 * Benutzer (#5)“), {{feld.email}} die E-Mail (leer bei einem gelöschten Benutzer).
 *
 * Nur die Methoden von ArrayAccess und __toString sind öffentlich – Mustache würde öffentliche Methoden mit dem Namen
 * eines Platzhalters aufrufen.
 *
 * @implements ArrayAccess<string, mixed>
 */
final class UserValue implements ArrayAccess, Stringable
{
    public const string EMAIL = 'email';

    public function __construct(private readonly int $id) {}

    public function __toString(): string
    {
        return (string) app(UserNames::class)->name($this->id);
    }

    public function offsetExists(mixed $offset): bool
    {
        return $offset === self::EMAIL;
    }

    public function offsetGet(mixed $offset): mixed
    {
        if ($offset !== self::EMAIL) {
            return null;
        }

        $email = User::query()->whereKey($this->id)->value('email');

        return $email === null ? null : (string) $email;
    }

    public function offsetSet(mixed $offset, mixed $value): void {}

    public function offsetUnset(mixed $offset): void {}
}
