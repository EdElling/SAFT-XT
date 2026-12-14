{{-- Reiter über den Listen „Läufe“ bzw. „Prozesse“ und „Vom Assistenten“ (App\Filament\Concerns\RunListTabs): Links zwischen zwei Seiten. --}}
@if ($visible)
    <x-filament::tabs data-run-list-tabs>
        <x-filament::tabs.item tag="a" :href="$list" :active="$active !== 'assistant'" :icon="$processes ? 'heroicon-m-arrow-path-rounded-square' : 'heroicon-m-play-circle'" data-run-tab="{{ $processes ? 'processes' : 'runs' }}">
            {{ __($processes ? 'processes.flow.plural' : 'processes.ui.plural') }}
        </x-filament::tabs.item>
        <x-filament::tabs.item tag="a" :href="$assistant" :active="$active === 'assistant'" icon="heroicon-m-sparkles"
            :badge="$proposed > 0 ? trans_choice('processes.ui.assistant_runs.proposed_badge', $proposed, ['count' => $proposed]) : null"
            badge-color="primary" data-run-tab="assistant">
            {{ __('processes.ui.assistant_runs.title') }}
        </x-filament::tabs.item>
    </x-filament::tabs>
@endif
