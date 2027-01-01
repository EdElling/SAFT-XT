{{-- Ablaufbild (App\Processes\Diagram\FlowDiagram, B-287): senkrechter Blockbaum aus den Sätzen der Zusammenfassung, ohne
    JavaScript. `status` ist der Zustand der Instanz in Worten, für den Schritt, an dem sie steht. --}}
<div class="saft-flow" data-flow-diagram>
    <style>
        .saft-flow { --flow-line: var(--gray-300); --flow-border: var(--gray-200); --flow-bg: #fff; --flow-muted: var(--gray-500); --flow-panel: var(--gray-50); font-size: .875rem; container-type: inline-size; }
        .dark .saft-flow { --flow-line: var(--gray-600); --flow-border: var(--gray-700); --flow-bg: var(--gray-900); --flow-muted: var(--gray-400); --flow-panel: rgb(255 255 255 / .03); }
        .saft-flow-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; align-items: center; }
        .saft-flow-list > li { width: 100%; display: flex; flex-direction: column; align-items: center; }
        .saft-flow-list > li + li::before, .saft-flow-down::before { content: ''; height: 1.25rem; width: 2px; background: var(--flow-line); }
        .saft-flow-down { display: flex; flex-direction: column; align-items: center; width: 100%; }
        .saft-flow-end { border: 1px solid var(--flow-border); background: var(--flow-panel); border-radius: 999px; padding: .375rem 1rem; max-width: 36rem; text-align: center; }
        .saft-flow-box { box-sizing: border-box; width: 100%; max-width: 36rem; display: flex; gap: .625rem; align-items: flex-start; border: 1px solid var(--flow-border); border-inline-start: 4px solid var(--flow-state, var(--flow-line)); background: var(--flow-bg); border-radius: .5rem; padding: .625rem .75rem; }
        .saft-flow-box > svg { flex: none; width: 1.25rem; height: 1.25rem; color: var(--flow-muted); }
        .saft-flow-single { width: 100%; display: flex; justify-content: center; }
        .saft-flow-text { flex: 1; min-width: 0; overflow-wrap: anywhere; }
        .saft-flow-meta { margin-top: .25rem; display: flex; flex-wrap: wrap; align-items: center; gap: .25rem .5rem; color: var(--flow-muted); font-size: .75rem; }
        .saft-flow-branches { width: 100%; display: grid; gap: .75rem; }
        @container (min-width: 40rem) { .saft-flow-branches.is-two { grid-template-columns: 1fr 1fr; } }
        .saft-flow-branch, .saft-flow-frame { box-sizing: border-box; width: 100%; border: 1px dashed var(--flow-line); border-radius: .75rem; background: var(--flow-panel); padding: .75rem; }
        .saft-flow-label { text-align: center; font-weight: 600; margin-bottom: .5rem; }
        .saft-flow-empty { text-align: center; color: var(--flow-muted); }
        .saft-flow-frame { border-style: solid; display: flex; flex-direction: column; align-items: center; }
        .saft-flow [data-state="done"] { --flow-state: var(--success-500); }
        .saft-flow [data-state="failed"] { --flow-state: var(--danger-600); }
        .saft-flow [data-state="current"], .saft-flow [data-state="inside"] { --flow-state: var(--primary-600); }
        .saft-flow [data-state="stopped"] { --flow-state: var(--warning-500); }
        .saft-flow [data-state="current"] { box-shadow: 0 0 0 2px var(--primary-600); }
        .saft-flow [data-state="not_run"] { opacity: .55; }
    </style>

    @if ($diagram['nodes'] === [])
        <p style="color: var(--flow-muted);">{{ __('processes.diagram.empty') }}</p>
    @else
        <ol class="saft-flow-list">
            <li>
                <div class="saft-flow-end" data-flow-start>
                    {{ $diagram['trigger']['text'] }}
                    @include('filament.processes.diagram-detail', ['detail' => $diagram['trigger']['detail'] ?? null])
                </div>
            </li>
            @include('filament.processes.diagram-nodes', ['nodes' => $diagram['nodes'], 'status' => $status ?? ''])
            <li>
                <div class="saft-flow-end" data-flow-end>{{ $diagram['end'] === null ? __('processes.diagram.end') : __('processes.diagram.end').': '.__('processes.status.'.$diagram['end']) }}</div>
            </li>
        </ol>
    @endif
</div>
