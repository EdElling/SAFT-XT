<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Stabile Kennungen der Blöcke beim Schreiben eines Dokuments (B-261): Eine vorhandene bleibt, eine fehlende, ungültige
 * oder doppelte wird die Art mit laufender Nummer. Eindeutig über das ganze Dokument.
 */
final class BlockIds
{
    /** @var array<string, true> */
    private array $taken = [];

    public function take(mixed $id, string $base): string
    {
        $id = is_string($id) ? trim($id) : '';

        if ($id === '' || isset($this->taken[$id]) || preg_match(ProcessFormat::ID_PATTERN, $id) !== 1) {
            $n = 1;
            $id = $base;

            while (isset($this->taken[$id])) {
                $id = $base.'_'.(++$n);
            }
        }

        $this->taken[$id] = true;

        return $id;
    }
}
