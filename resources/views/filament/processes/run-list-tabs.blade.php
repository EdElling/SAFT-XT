{{-- Reiter über den Listen „Läufe“ und „Läufe des Assistenten“ (App\Filament\Concerns\RunListTabs): Links zwischen zwei Seiten. --}}
@if ($visible)
    <x-filament::tabs data-run-list-tabs>
        <x-filament::tabs.item tag="a" :href="$runs" :active="$active === 'runs'" icon="heroicon-m-play-circle" data-run-tab="runs">
            {{ __('processes.ui.plural') }}
        </x-filament::tabs.item>
        <x-filament::tabs.item tag="a" :href="$assistant" :active="$active === 'assistant'" icon="heroicon-m-sparkles"
            :badge="$proposed > 0 ? trans_choice('processes.ui.assistant_runs.proposed_badge', $proposed, ['count' => $proposed]) : null"
            badge-color="primary" data-run-tab="assistant">
            {{ __('processes.ui.assistant_runs.title') }}
        </x-filament::tabs.item>
    </x-filament::tabs>
@endif
