{{-- Sicht „Starten“ (B-273 W3, Nr. 107): Braucht mich, Gruppen mit Kacheln, Weitere, Meine Automatisierungen. --}}
@php($board = $this->board)
<x-filament-widgets::widget>
    <x-filament::section :compact="! $page" data-automation-start>
        @unless ($page)
            <x-slot name="heading">{{ __('dashboard.automation_start') }}</x-slot>
            <x-slot name="afterHeader">
                <x-filament::link :href="$this->overviewUrl()" size="sm">{{ __('automation.open_page') }}</x-filament::link>
            </x-slot>
        @endunless

        @if ($board->isEmpty())
            <p data-automation-empty>{{ __('automation.empty') }}</p>
        @else
            @if ($board->needsMe())
                <div class="saft-automation-heading">{{ __('automation.needs_me.heading') }}</div>
                <div class="saft-automation-list" data-automation-needs-me>
                    @if ($board->openTasks > 0)
                        <div>
                            <x-filament::link :href="$this->tasksUrl()">{{ trans_choice('automation.needs_me.tasks', $board->openTasks, ['count' => $board->openTasks]) }}</x-filament::link>
                        </div>
                    @endif
                    @foreach ($board->previews as $preview)
                        <div>
                            <x-filament::link :href="$this->instanceUrl($preview)">
                                {{ __('automation.needs_me.preview', ['name' => $preview->displayName()]) }}
                            </x-filament::link>
                            @if ($preview->expires_at)
                                <span class="saft-automation-tile-meta">· {{ __('automation.needs_me.expires', ['at' => $this->dateTime($preview->expires_at)]) }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            @foreach ($board->sections as $section)
                <div class="saft-automation-heading" data-automation-group="{{ $section['group']?->uuid ?? 'other' }}">
                    {{ $section['group']?->displayName() ?? __('automation.other') }}
                </div>
                @if (filled($section['group']?->getTranslation('description', app()->getLocale())))
                    <p class="saft-automation-tile-meta" style="margin-bottom:.5rem">{{ $section['group']->getTranslation('description', app()->getLocale()) }}</p>
                @endif
                <div class="saft-automation-grid">
                    @foreach ($section['tiles'] as $tile)
                        <x-automation-tile :tile="$tile" :host="$this" wire:key="tile-{{ $tile->key() }}" />
                    @endforeach
                </div>
            @endforeach

            @if ($board->personal !== [])
                <div class="saft-automation-heading" data-automation-group="personal">{{ __('automation.personal') }}</div>
                <div class="saft-automation-grid">
                    @foreach ($board->personal as $tile)
                        <x-automation-tile :tile="$tile" :host="$this" wire:key="tile-{{ $tile->key() }}" />
                    @endforeach
                </div>
            @endif
        @endif
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-widgets::widget>
