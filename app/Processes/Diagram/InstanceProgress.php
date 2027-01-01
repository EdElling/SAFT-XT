<?php

declare(strict_types=1);

namespace App\Processes\Diagram;

use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Processes\ProcessFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Stand einer Instanz je Schritt des Ablaufbilds (B-287, ARCHITECTURE Nr. 120), aus Protokoll und Position:
 *
 * - Je Block zählt die letzte Zeile des Protokolls, in einer Wiederholung nur die des letzten Durchgangs. Ein Fehler aus
 *   einem früheren Versuch („Schritt wiederholen“) zählt nicht mehr.
 * - Unter „Je Treffer“ stehen Anzahlen statt eines Zustands. Ein `if` protokolliert dort nicht und bleibt ohne Stand.
 * - Nach einem Fehler steht die Position am Anfang des zurückgerollten Stücks; den gescheiterten Schritt nennt darum
 *   das Protokoll, die Position nur, wo es keine Fehlerzeile gibt (Frist oder Höchstzahl ohne Zweig).
 */
final class InstanceProgress
{
    public const string DONE = 'done';

    public const string FAILED = 'failed';

    public const string SKIPPED = 'skipped';

    public const string CURRENT = 'current';

    /** Eine Wiederholung, in der die Instanz gerade steht. */
    public const string INSIDE = 'inside';

    /** Abgebrochen oder verfallen: Hier endete die Instanz. */
    public const string STOPPED = 'stopped';

    public const string OPEN = 'open';

    public const string NOT_RUN = 'not_run';

    /** @var array<string, array{state: string, notes: list<string>, counted: bool}> je Stelle im Dokument */
    private array $progress = [];

    /** @var array<string, Collection<int, ProcessStep>> Zeilen ausserhalb von „Je Treffer“ je Block */
    private array $rows = [];

    /** @var array<string, array<string, int>> Anzahl je Block unter „Je Treffer“ und Zustand */
    private array $counts = [];

    /** Stelle der Position, z. B. `steps[1].then[0]`. */
    private readonly string $position;

    /** @var array<string, int> laufender Durchgang je Wiederholung */
    private readonly array $loops;

    private bool $failureNamed = false;

    private function __construct(private readonly ProcessInstance $instance)
    {
        $position = (array) $instance->position;
        $path = $instance->isProcess() ? array_values((array) ($position['path'] ?? [0])) : [(int) ($position['index'] ?? 0)];
        $at = 'steps';

        foreach ($path as $i => $part) {
            $at .= $i % 2 === 0 ? "[{$part}]" : ".{$part}";
        }

        $this->position = $at;
        $this->loops = array_map('intval', (array) ($position['loops'] ?? []));
    }

    /**
     * @param  list<array<string, mixed>>  $nodes  Knoten aus ProcessSummary::tree()
     * @return array<string, array{state: string, notes: list<string>, counted: bool}>
     */
    public static function of(ProcessInstance $instance, array $nodes): array
    {
        $progress = new self($instance);
        $progress->read($nodes);
        $progress->walk($nodes, [], false);

        return $progress->progress;
    }

    /** @param  list<array<string, mixed>>  $nodes */
    private function read(array $nodes): void
    {
        [$single, $perHit] = self::ids($nodes, false);

        if ($single !== []) {
            $rows = ProcessStep::query()->where('process_instance_id', $this->instance->id)->whereIn('block', $single)->orderBy('id')
                ->get(['id', 'block', 'hit', 'attempt', 'status', 'output'])
                ->reject(fn (ProcessStep $row): bool => $row->status === ProcessStep::FAILED && $row->attempt < $this->instance->attempt());
            $this->failureNamed = $rows->contains(static fn (ProcessStep $row): bool => $row->status === ProcessStep::FAILED);

            foreach ($rows as $row) {
                ($this->rows[$row->block] ??= collect())->push($row);
            }
        }

        if ($perHit === []) {
            return;
        }

        // Zählt Treffer, nicht Zeilen: Nach einem neuen Versuch kann ein Treffer zwei haben.
        $steps = fn (string $block, string $status): Builder => ProcessStep::query()
            ->where('process_instance_id', $this->instance->id)->where('block', $block)->where('status', $status);
        $found = ProcessStep::query()->where('process_instance_id', $this->instance->id)->whereIn('block', $perHit)
            ->distinct()->get(['block', 'status']);

        foreach ($found as $row) {
            $hits = $steps($row->block, $row->status);

            // Gescheitert und im neuen Versuch gelungen: gilt als erledigt.
            if ($row->status === ProcessStep::FAILED && $this->instance->attempt() > 0) {
                $hits->whereNotIn('hit', $steps($row->block, ProcessStep::DONE)->select('hit'));
            }

            $this->counts[$row->block][$row->status] = $hits->distinct()->count('hit');
        }
    }

    /**
     * Kennungen der Blöcke: [ausserhalb von „Je Treffer“, darunter und die Schleife selbst].
     *
     * @param  list<array<string, mixed>>  $nodes
     * @return array{list<string>, list<string>}
     */
    private static function ids(array $nodes, bool $perHit): array
    {
        $ids = [[], []];

        foreach ($nodes as $node) {
            $inside = $perHit || $node['block'] === ProcessFormat::FOREACH;

            if ($node['id'] !== null) {
                $ids[$inside ? 1 : 0][] = (string) $node['id'];
            }

            foreach ($node['branches'] as $branch) {
                $below = self::ids($branch['nodes'], $inside);
                $ids = [[...$ids[0], ...$below[0]], [...$ids[1], ...$below[1]]];
            }
        }

        return $ids;
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @param  array<string, int>  $passes  letzter Durchgang je Wiederholung, in der die Knoten stehen
     * @param  bool  $settled  der Zweig wird nicht mehr durchlaufen: Was ohne Zeile ist, wurde nicht ausgeführt
     */
    private function walk(array $nodes, array $passes, bool $settled): void
    {
        foreach ($nodes as $node) {
            $path = (string) $node['path'];

            if ($node['block'] === ProcessFormat::FOREACH) {
                $this->loop($node, $settled);

                continue;
            }

            $row = $this->last((string) $node['id'], $passes);
            $inside = str_starts_with($this->position, $path.'.');
            $state = match (true) {
                $inside && $node['block'] === ProcessFormat::REPEAT && ! str_starts_with($this->position, $path.'.on_max') => match (true) {
                    $this->instance->isOpen() => self::INSIDE,
                    // Höchstzahl ohne Zweig, oder ein Schritt des Durchgangs ist gescheitert.
                    $this->instance->status === ProcessInstance::FAILED => self::FAILED,
                    default => self::STOPPED,
                },
                default => $this->state($path, $row?->status, $settled),
            };
            $output = (array) ($row->output ?? []);
            $own = $passes;
            $notes = [];

            if ($node['block'] === ProcessFormat::REPEAT) {
                $pass = $this->loops[(string) $node['id']] ?? (isset($output['passes']) ? (int) $output['passes'] : null);

                if ($pass !== null) {
                    $own[(string) $node['id']] = $pass;
                    $notes[] = (string) __('processes.diagram.pass', ['number' => $pass]);
                }
            }

            if ($node['block'] === ProcessFormat::SELECT && isset($output['count'])) {
                $notes[] = trans_choice('processes.diagram.hits', (int) $output['count'], ['count' => (int) $output['count']]);
            }

            if (($row->attempt ?? 0) > 0) {
                $notes[] = (string) __('processes.flow.attempt', ['number' => $row->attempt + 1]);
            }

            $this->progress[$path] = ['state' => $state, 'notes' => $notes, 'counted' => false];
            $over = ! $inside && ! in_array($state, [self::OPEN, self::CURRENT], true);

            foreach ($node['branches'] as $branch) {
                $taken = $output['branch'] ?? null;
                $this->walk(
                    $branch['nodes'],
                    // Nach der Höchstzahl ist die Wiederholung vorbei, ihre Zeilen tragen keinen Durchgang mehr.
                    $branch['key'] === 'on_max' ? $passes : $own,
                    $settled || $over || ($taken !== null && $taken !== $branch['key']),
                );
            }
        }
    }

    /**
     * „Je Treffer“: Anzahlen an der Schleife und an ihren Schritten.
     *
     * @param  array<string, mixed>  $node
     */
    private function loop(array $node, bool $settled): void
    {
        $path = (string) $node['path'];
        $counts = $this->counts[(string) $node['id']] ?? [];
        $this->progress[$path] = ['state' => $this->state($path, self::countState($counts), $settled), 'notes' => self::countNotes($counts, 'deselected'), 'counted' => $counts !== []];
        $settled = $settled || ! in_array($this->progress[$path]['state'], [self::OPEN, self::CURRENT], true);

        foreach ($node['branches'] as $branch) {
            $this->hitSteps($branch['nodes'], $settled);
        }
    }

    /** @param  list<array<string, mixed>>  $nodes */
    private function hitSteps(array $nodes, bool $settled): void
    {
        foreach ($nodes as $node) {
            $counts = $this->counts[(string) $node['id']] ?? [];

            if ($counts !== []) {
                $this->progress[(string) $node['path']] = ['state' => (string) self::countState($counts), 'notes' => self::countNotes($counts, 'skipped'), 'counted' => true];
            } elseif ($node['block'] !== ProcessFormat::IF) {
                $this->progress[(string) $node['path']] = ['state' => $settled ? self::NOT_RUN : self::OPEN, 'notes' => [], 'counted' => false];
            }

            foreach ($node['branches'] as $branch) {
                $this->hitSteps($branch['nodes'], $settled);
            }
        }
    }

    private function state(string $path, ?string $status, bool $settled): string
    {
        $here = $this->position === $path;

        return match (true) {
            $here && $this->instance->isOpen() => self::CURRENT,
            $here && $this->instance->status === ProcessInstance::CANCELLED => self::STOPPED,
            $here && $this->instance->status === ProcessInstance::FAILED && ! $this->failureNamed => self::FAILED,
            $status !== null => $status,
            // Ohne Zeile, aber vor der Position in derselben Liste: durchlaufen (Vorschau, Schleife ohne Treffer).
            ! $settled && $this->passed($path) => self::DONE,
            $settled || ! $this->instance->isOpen() => self::NOT_RUN,
            default => self::OPEN,
        };
    }

    /** Steht die Position in derselben Liste weiter hinten, auch in einem Zweig eines späteren Blocks? */
    private function passed(string $path): bool
    {
        if (preg_match('/^(.*)\[(\d+)\]$/', $path, $own) !== 1) {
            return false;
        }

        return preg_match('/^'.preg_quote($own[1], '/').'\[(\d+)\]/', $this->position, $at) === 1 && (int) $at[1] > (int) $own[2];
    }

    /** @param  array<string, int>  $passes */
    private function last(string $block, array $passes): ?ProcessStep
    {
        return ($this->rows[$block] ?? null)?->last(static function (ProcessStep $row) use ($passes): bool {
            preg_match_all('/([a-z][a-z0-9_]*):(\d+)/', $row->hit, $found);
            $logged = array_combine($found[1], array_map('intval', $found[2]));

            foreach ($passes as $loop => $pass) {
                if (($logged[$loop] ?? $pass) !== $pass) {
                    return false;
                }
            }

            return true;
        });
    }

    /**
     * Ein einziger gescheiterter Treffer genügt, damit der Schritt nicht als erledigt dasteht.
     *
     * @param  array<string, int>  $counts
     */
    private static function countState(array $counts): ?string
    {
        return match (true) {
            $counts === [] => null,
            ($counts[ProcessStep::FAILED] ?? 0) > 0 => self::FAILED,
            default => self::DONE,
        };
    }

    /**
     * @param  array<string, int>  $counts
     * @return list<string>
     */
    private static function countNotes(array $counts, string $skipped): array
    {
        $notes = [];

        foreach ([ProcessStep::DONE => 'done', ProcessStep::FAILED => 'failed', ProcessStep::SKIPPED => $skipped] as $status => $text) {
            if (($counts[$status] ?? 0) > 0) {
                $notes[] = (string) __('processes.diagram.count_'.$text, ['count' => $counts[$status]]);
            }
        }

        return $notes;
    }
}
