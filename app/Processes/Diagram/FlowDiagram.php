<?php

declare(strict_types=1);

namespace App\Processes\Diagram;

use App\Models\ProcessInstance;
use App\Processes\ProcessFormat;
use App\Processes\ProcessSummary;

/**
 * Ablaufbild einer Definition (B-287, WORKFLOWS.md §5, ARCHITECTURE Nr. 120): der Blockbaum aus ProcessSummary::tree(),
 * auf der Seite einer Instanz dazu der Stand je Schritt (InstanceProgress). Nur lesend; die Sätze sind die der
 * Zusammenfassung.
 */
final class FlowDiagram
{
    private const array ICONS = [
        ProcessFormat::SELECT => 'heroicon-o-funnel',
        ProcessFormat::PREVIEW => 'heroicon-o-eye',
        ProcessFormat::FOREACH => 'heroicon-o-queue-list',
        ProcessFormat::IF => 'heroicon-o-question-mark-circle',
        ProcessFormat::WAIT => 'heroicon-o-clock',
        ProcessFormat::HUMAN => 'heroicon-o-user',
        ProcessFormat::REPEAT => 'heroicon-o-arrow-path',
        ProcessFormat::CALL => 'heroicon-o-arrow-top-right-on-square',
        ProcessFormat::FAIL => 'heroicon-o-x-circle',
        ProcessFormat::END => 'heroicon-o-stop-circle',
    ];

    public function __construct(private readonly ProcessSummary $summary) {}

    /**
     * @param  array<string, mixed>  $document
     * @return array{trigger: array{text: string, detail?: string}, nodes: list<array<string, mixed>>, instance: bool, end: string|null}
     */
    public function forDocument(array $document): array
    {
        $tree = $this->summary->tree($document);

        return [...$tree, 'nodes' => self::decorate($tree['nodes'], null), 'instance' => false, 'end' => null];
    }

    /** @return array{trigger: array{text: string, detail?: string}, nodes: list<array<string, mixed>>, instance: bool, end: string|null} */
    public function forInstance(ProcessInstance $instance): array
    {
        // Es gilt die Definition, mit der die Instanz läuft, nicht die neueste Version.
        $tree = $this->summary->tree($instance->document());

        return [
            ...$tree,
            'nodes' => self::decorate($tree['nodes'], InstanceProgress::of($instance, $tree['nodes'])),
            'instance' => true,
            'end' => $instance->isOpen() ? null : $instance->displayStatus(),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @param  array<string, array{state: string, notes: list<string>, counted: bool}>|null  $progress  je Stelle im Dokument
     * @return list<array<string, mixed>>
     */
    private static function decorate(array $nodes, ?array $progress): array
    {
        return array_map(static fn (array $node): array => [
            ...$node,
            'icon' => self::ICONS[$node['block']] ?? 'heroicon-o-bolt',
            // Schleifen rahmen ihre Schritte, Entscheidungen und Fristen stehen als Zweige darunter.
            'loop' => in_array($node['block'], [ProcessFormat::FOREACH, ProcessFormat::REPEAT], true),
            'progress' => $progress === null ? null : ($progress[$node['path']] ?? null),
            'branches' => array_map(static fn (array $branch): array => [
                ...$branch,
                'title' => match ($branch['key']) {
                    'then' => (string) __('processes.diagram.yes'),
                    'else' => (string) __('processes.diagram.no'),
                    default => $branch['label'],
                },
                'nodes' => self::decorate($branch['nodes'], $progress),
            ], $node['branches']),
        ], $nodes);
    }
}
