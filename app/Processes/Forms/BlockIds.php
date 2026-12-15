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

    /**
     * Kennungen der gesperrten Schritte vormerken (B-142 P5.3a): Sie gehen im Wortlaut ins Dokument, eine neu vergebene
     * Kennung darf ihnen nicht gleichen.
     */
    public function reserve(mixed $state): self
    {
        foreach (is_array($state) ? $state : [] as $value) {
            if (is_array($value) && ($value['type'] ?? null) === RawPart::TYPE && RawPart::holds($value)) {
                $this->reserveBlock(RawPart::block($value));
            } elseif (is_array($value)) {
                $this->reserve($value);
            }
        }

        return $this;
    }

    private function reserveBlock(mixed $block): void
    {
        if (! is_array($block)) {
            return;
        }

        if (is_string($block['id'] ?? null) && $block['id'] !== '') {
            $this->taken[$block['id']] = true;
        }

        foreach (ProcessFormat::NESTED as $key) {
            foreach (is_array($block[$key] ?? null) ? $block[$key] : [] as $inner) {
                $this->reserveBlock($inner);
            }
        }
    }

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
