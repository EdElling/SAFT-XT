{{-- Knoten einer Liste des Ablaufbilds als <li>; ruft sich für die Zweige selbst auf. --}}
@foreach ($nodes as $node)
    @php
        $progress = $node['progress'];
        $state = $progress['state'] ?? null;
        $color = match ($state) {
            'done' => 'success', 'failed' => 'danger', 'current' => 'primary', 'stopped' => 'warning', default => 'gray',
        };
        $loopBranch = $node['loop'] ? ($node['branches'][0] ?? null) : null;
        $branches = $node['loop'] ? array_slice($node['branches'], 1) : $node['branches'];
        // „Je Treffer“ sagen die Anzahlen den Stand; „Erledigt · 4 erledigt“ wäre doppelt.
        $badge = $state !== null && $state !== 'inside' && ! ($progress['counted'] && $state !== 'current');
        $decision = $node['block'] === 'if';
    @endphp
    <li wire:key="flow-{{ $node['path'] }}">
        <div @class(['saft-flow-frame' => $node['loop'], 'saft-flow-single' => ! $node['loop']])>
            <div class="saft-flow-box" data-flow-step="{{ $node['id'] }}" @if ($state !== null) data-state="{{ $state }}" @endif @if ($state === 'current') aria-current="step" @endif>
                <x-filament::icon :icon="$node['icon']" />
                <div class="saft-flow-text">
                    <div>{{ $node['text'] }}</div>
                    @include('filament.processes.diagram-detail', ['detail' => $node['detail']])
                    @if ($badge || ($progress['notes'] ?? []) !== [])
                        <div class="saft-flow-meta">
                            @if ($badge)
                                <x-filament::badge :color="$color" size="sm">{{ $state === 'current' ? $status : __('processes.diagram.'.$state) }}</x-filament::badge>
                            @endif
                            @if ($progress['notes'] !== [])
                                <span>{{ implode(' · ', $progress['notes']) }}</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
            @if ($loopBranch !== null && $loopBranch['nodes'] !== [])
                <div class="saft-flow-down">
                    <ol class="saft-flow-list" style="width: 100%;">
                        @include('filament.processes.diagram-nodes', ['nodes' => $loopBranch['nodes'], 'status' => $status])
                    </ol>
                </div>
            @endif
        </div>

        @if ($branches !== [])
            <div class="saft-flow-down">
                <div @class(['saft-flow-branches', 'is-two' => $decision])>
                    @foreach ($branches as $branch)
                        <div class="saft-flow-branch" data-flow-branch="{{ $branch['key'] }}">
                            <div class="saft-flow-label" @if ($branch['nodes'] === []) style="margin: 0; font-weight: 400;" @endif>{{ $branch['title'] }}</div>
                            @if ($branch['nodes'] !== [])
                                <ol class="saft-flow-list">
                                    @include('filament.processes.diagram-nodes', ['nodes' => $branch['nodes'], 'status' => $status])
                                </ol>
                            @endif
                        </div>
                    @endforeach
                    @if ($decision && count($branches) === 1)
                        <div class="saft-flow-branch" data-flow-branch="else">
                            <div class="saft-flow-label">{{ __('processes.diagram.no') }}</div>
                            <div class="saft-flow-empty">{{ __('processes.diagram.continue') }}</div>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </li>
@endforeach
