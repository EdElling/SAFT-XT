{{-- Automatisierung › Übersicht (B-273 W3, Nr. 107): Reiter „Starten | Handlungsbedarf“, darunter der jeweilige Baustein. --}}
<x-filament-panels::page>
    @if ($app === null)
        <x-filament::section>
            <p data-automation-no-app>{{ __('automation.no_app') }}</p>
        </x-filament::section>
    @else
        @if ($monitor)
            <x-filament::tabs data-automation-views>
                <x-filament::tabs.item :active="$view_mode === 'start'" wire:click="show('start')" icon="heroicon-o-play">
                    {{ __('automation.views.start') }}
                </x-filament::tabs.item>
                <x-filament::tabs.item :active="$view_mode === 'monitor'" wire:click="show('monitor')" icon="heroicon-o-eye">
                    {{ __('automation.views.monitor') }}
                </x-filament::tabs.item>
            </x-filament::tabs>
        @endif

        @if ($view_mode === 'monitor' && $monitor)
            @livewire(\App\Livewire\AutomationMonitor::class, [], key('automation-monitor-'.$app->id))
        @else
            @livewire(\App\Filament\Widgets\AutomationStartWidget::class, ['page' => true], key('automation-start-'.$app->id))
        @endif
    @endif
</x-filament-panels::page>
