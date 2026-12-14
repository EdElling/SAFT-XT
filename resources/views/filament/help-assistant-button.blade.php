{{-- Knöpfe in der Kopfzeile (B-051 A1a, getrennt seit P6a.2a, Nachtrag zu Nr. 53): „?“ öffnet seitlich die Hilfe und nennt
     ihr die aktuelle Seite, der Stern „Assistent · Daten“ mit Recht in der aktuellen App. $help, $data: verfügbar. --}}
<div data-help-button-wrapper style="display: flex; align-items: center; gap: .25rem;">
    @if ($data)
        <x-filament::icon-button
            icon="heroicon-o-sparkles"
            color="gray"
            size="lg"
            :label="__('assistant_chat.tab_data')"
            :tooltip="__('assistant_chat.tab_data')"
            x-on:click="$dispatch('open-modal', { id: 'saft-data-assistant' })"
            data-assistant-button
        />
    @endif

    @if ($help)
        <x-filament::icon-button
            icon="heroicon-o-question-mark-circle"
            color="gray"
            size="lg"
            :label="__('help.button')"
            :tooltip="__('help.button')"
            x-on:click="Livewire.dispatch('help-page', { title: document.title, path: location.pathname }); $dispatch('open-modal', { id: 'saft-help-assistant' })"
            data-help-button
        />
    @endif

    @if ($help)
        <x-filament::modal id="saft-help-assistant" slide-over width="xl" :heading="__('help.title')" :description="__('help.button_help')">
            @livewire(\App\Livewire\HelpAssistantChat::class, ['compact' => true], key('help-assistant-panel'))
        </x-filament::modal>
    @endif

    @if ($data)
        <x-filament::modal id="saft-data-assistant" slide-over width="xl" :heading="__('assistant_chat.tab_data')" :description="__('assistant_chat.button_data')">
            <div data-assistant-panel>
                @livewire(\App\Livewire\AssistantChat::class, [], key('assistant-data-panel'))
            </div>
        </x-filament::modal>
    @endif
</div>
