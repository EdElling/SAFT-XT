{{-- Kachel eines Laufs oder Prozesses (B-273 W3, Nr. 107). Daten und Rechte aus AutomationTile; Links und Knopf vom
     einbindenden Baustein ($host: AutomationStartWidget). --}}
@props(['tile', 'host'])
@php
    /** @var \App\Processes\Overview\AutomationTile $tile */
    $definition = $tile->definition;
    $description = $definition->getTranslation('description', app()->getLocale());
    $definitionUrl = $host->definitionUrl($tile);
    $shown = $tile->open ?? $tile->last;
@endphp
<div @class(['saft-automation-tile', 'saft-automation-tile-inactive' => ! $tile->active]) data-automation-tile="{{ $definition->key }}" @if (! $tile->active) data-automation-inactive @endif>
    <div class="saft-automation-tile-head">
        <div>
            <div class="saft-automation-tile-name">
                @if ($definitionUrl)
                    <x-filament::link :href="$definitionUrl" color="gray">{{ $definition->displayName() }}</x-filament::link>
                @else
                    {{ $definition->displayName() }}
                @endif
            </div>
            <div class="saft-automation-tile-meta">
                {{ __($tile->isProcess() ? 'automation.tile.process' : 'automation.tile.run') }}@if ($tile->personal) · {{ __('automation.tile.personal') }}@endif
            </div>
        </div>
        @if (! $tile->active)
            <x-filament::badge color="gray" size="sm">
                {{ __($definition->current_version === null ? 'automation.tile.not_released' : 'automation.tile.inactive') }}
            </x-filament::badge>
        @endif
    </div>

    @if (filled($description))
        <div class="saft-automation-tile-desc">{{ $description }}</div>
    @endif

    <div class="saft-automation-tile-meta">
        @if ($shown)
            <div data-automation-last>
                {{ __($tile->open ? 'automation.tile.open' : 'automation.tile.last') }}
                {{ $host->dateTime($shown->started_at) }}
                <x-filament::badge :color="$host->statusColor($shown)" size="sm" style="display:inline-flex">
                    {{ $host->statusLabel($shown) }}
                </x-filament::badge>
                @if (! $tile->isProcess() && ($counters = $shown->counter()) !== [])
                    · {{ __('automation.tile.counters', ['processed' => $counters['processed'] ?? 0, 'failed' => $counters['failed'] ?? 0]) }}
                @endif
            </div>
        @elseif (! $tile->isProcess())
            <div>{{ __('automation.tile.never') }}</div>
        @endif

        @if ($tile->next)
            <div data-automation-next>{{ __('automation.tile.next', ['at' => $host->dateTime($tile->next)]) }}</div>
        @endif

        @if ($tile->isProcess())
            <div data-automation-counts>{{ __('automation.tile.counts', ['running' => $tile->running, 'waiting' => $tile->waiting]) }}</div>
        @endif

        @if ($tile->recordTable !== null)
            <div data-automation-record>
                {{ __($tile->manualAtRecord ? 'automation.tile.at_record_manual' : 'automation.tile.at_record', ['table' => $tile->recordTable]) }}
            </div>
        @endif
    </div>

    <div class="saft-automation-tile-foot">
        @if ($tile->button === \App\Processes\Overview\AutomationTile::INACTIVE)
            @if ($editUrl = $host->editUrl($tile))
                <x-filament::button tag="a" :href="$editUrl" color="gray" icon="heroicon-o-pencil-square" size="sm">
                    {{ __('automation.tile.edit') }}
                </x-filament::button>
            @endif
        @elseif ($tile->button === \App\Processes\Overview\AutomationTile::START)
            {{ ($host->startAction)(['definition' => $definition->uuid]) }}
        @elseif ($tile->button === \App\Processes\Overview\AutomationTile::PREVIEW)
            <x-filament::button tag="a" :href="$host->instanceUrl($tile->open)" icon="heroicon-o-eye" size="sm">
                {{ __('automation.tile.preview') }}
            </x-filament::button>
        @elseif ($tile->button === \App\Processes\Overview\AutomationTile::RUNNING && $tile->viewInstance)
            <x-filament::button tag="a" :href="$host->instanceUrl($tile->open)" color="gray" icon="heroicon-o-arrow-path" size="sm">
                {{ __('automation.tile.running') }}
            </x-filament::button>
        @elseif ($tile->recordTable !== null && $tile->manualAtRecord)
            <x-filament::button tag="a" :href="$host->tableUrl($tile)" color="gray" icon="heroicon-o-table-cells" size="sm">
                {{ __('automation.tile.open_table') }}
            </x-filament::button>
        @endif

        @if ($tile->isProcess() && $tile->instancesLink)
            <x-filament::link :href="$host->instancesUrl($tile)" size="sm">{{ __('automation.tile.instances') }}</x-filament::link>
        @elseif (! $tile->isProcess() && $tile->button !== \App\Processes\Overview\AutomationTile::RUNNING && $tile->last && $tile->viewInstance)
            <x-filament::link :href="$host->instanceUrl($tile->last)" size="sm">{{ __('automation.tile.last_link') }}</x-filament::link>
        @endif
    </div>
</div>
