{{-- Knopf „?“ in der Kopfzeile: öffnet seitlich die Hilfe und – mit Recht in der aktuellen App – „Assistent · Daten“ als
     zweiten Reiter (B-051 A1a); der Hilfe nennt er die aktuelle Seite. $help, $data: verfügbar. --}}
<div data-help-button-wrapper>
    <x-filament::icon-button
        icon="heroicon-o-question-mark-circle"
        color="gray"
        size="lg"
        :label="__('help.button')"
        :tooltip="__('help.button')"
        x-on:click="Livewire.dispatch('help-page', { title: document.title, path: location.pathname }); $dispatch('open-modal', { id: 'saft-help-assistant' })"
        data-help-button
    />

    <x-filament::modal id="saft-help-assistant" slide-over width="xl"
                       :heading="$help && $data ? __('assistant_chat.panel_title') : ($help ? __('help.title') : __('assistant_chat.tab_data'))"
                       :description="$help ? __('help.button_help') : null">
        <div x-data="{ tab: @js($help ? 'help' : 'data') }">
            @if ($help && $data)
                <x-filament::tabs style="margin-bottom: 1rem" data-assistant-tabs>
                    <x-filament::tabs.item alpine-active="tab === 'help'" x-on:click="tab = 'help'" icon="heroicon-m-question-mark-circle" data-tab-help>
                        {{ __('assistant_chat.tab_help') }}
                    </x-filament::tabs.item>
                    <x-filament::tabs.item alpine-active="tab === 'data'" x-on:click="tab = 'data'" icon="heroicon-m-sparkles" data-tab-data>
                        {{ __('assistant_chat.tab_data') }}
                    </x-filament::tabs.item>
                </x-filament::tabs>
            @endif

            @if ($help)
                <div x-show="tab === 'help'">
                    @livewire(\App\Livewire\HelpAssistantChat::class, ['compact' => true], key('help-assistant-panel'))
                </div>
            @endif

            @if ($data)
                <div x-show="tab === 'data'" x-cloak>
                    @livewire(\App\Livewire\AssistantChat::class, [], key('assistant-data-panel'))
                </div>
            @endif
        </div>
    </x-filament::modal>
</div>
