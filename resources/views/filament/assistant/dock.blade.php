{{--
    Formular-Assistent als Chat im Andockfenster rechts (B-211, ARCHITECTURE Nr. 67; App\Filament\Concerns\ChatsWithAssistant).
    Ab 1280 px steht das Fenster neben dem Editor und der Inhalt rückt zusammen, darunter überlagert es ihn und schliesst
    sich nach einem übernommenen Vorschlag. Der Knopf „Assistent“ der Seite öffnet und schliesst es (Ereignis
    saft-assistant-toggle); offen/zu merkt sich der Browser je Assistent und Anlegen/Bearbeiten. Läuft die Runde als
    Arbeit (Lauf-Assistent, B-233), fragt das Fenster alle 2 s nach (pollAssistant); Antworten kommen dann als HTML.
    $assistant: ChatsWithAssistant::assistantView()
--}}
@php /** @var array<string, mixed> $assistant */ @endphp
@if ($assistant['available'])
    @php($texts = $assistant['texts'])
    @php($entries = $assistant['entries'])
    @php($last = array_key_last($entries))
    @php($working = $assistant['working'] ?? false)
    @php($openOptions = $assistant['awaits'] && $last !== null && (($entries[$last]['meta']['options'] ?? []) !== []))
    <div x-data="{
            open: $persist(@js($assistant['open'])).as(@js('saft-assistant-dock-'.$assistant['name'].($assistant['open'] ? '-new' : ''))),
            init() { if (@js($assistant['force'] ?? false)) { this.open = true } this.mark(); this.$watch('open', () => this.mark()) },
            mark() { document.documentElement.classList.toggle('saft-dock-open', this.open) },
            destroy() { document.documentElement.classList.remove('saft-dock-open') },
         }"
         x-on:saft-assistant-toggle.window="open = ! open"
         x-on:saft-assistant-applied.window="if (window.innerWidth < 1280) open = false"
         data-assistant-dock="{{ $assistant['name'] }}">
        @include('livewire.partials.chat-style')
        <style>
            .saft-dock { position: fixed; top: var(--topbar-height, 4rem); inset-inline-end: 0; bottom: 0; z-index: 25; width: min(24rem, 100vw);
                display: flex; flex-direction: column; background: var(--color-white, #fff); border-inline-start: 1px solid var(--gray-200); box-shadow: -4px 0 16px rgb(0 0 0 / .06); }
            .dark .saft-dock { background: var(--gray-900); border-color: var(--gray-700); }
            .saft-dock-head { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .75rem 1rem; border-bottom: 1px solid var(--gray-200); font-weight: 600; }
            .dark .saft-dock-head { border-color: var(--gray-700); }
            .saft-dock-head .title { display: flex; align-items: center; gap: .4rem; min-width: 0; }
            .saft-dock-head .title svg { width: 1.1rem; height: 1.1rem; flex: none; color: var(--primary-500); }
            .saft-dock-body { flex: 1; overflow-y: auto; padding: 1rem; display: flex; flex-direction: column; gap: .8rem; font-size: .875rem; }
            .saft-dock-body .text { white-space: pre-line; }
            .saft-dock-body .saft-help-msg ul { list-style: disc; padding-inline-start: 1.25rem; margin-top: .3rem; white-space: normal; }
            .saft-dock-body .saft-help-answer > * + * { margin-top: .4rem; }
            .saft-dock-body .saft-help-answer ul, .saft-dock-body .saft-help-answer ol { padding-inline-start: 1.25rem; list-style: revert; }
            .saft-dock-body li.saft-dock-depth { list-style: circle; }
            .saft-dock-body .applied .text::before { content: '✓ '; color: var(--success-600); font-weight: 600; }
            .saft-dock-foot { border-top: 1px solid var(--gray-200); padding: .75rem 1rem; display: flex; flex-direction: column; gap: .5rem; }
            .dark .saft-dock-foot { border-color: var(--gray-700); }
            .saft-dock-foot .row { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; }
            .saft-dock-foot .row .spacer { flex: 1; }
            @media (min-width: 1280px) { html.saft-dock-open .fi-main-ctn { padding-inline-end: 24rem; } }
            @media (max-width: 639px) { .saft-dock { width: 100vw; } }
        </style>

        <aside class="saft-dock" x-show="open" x-cloak x-transition.opacity aria-label="{{ $texts['title'] }}" data-assistant-dock-panel>
            <div class="saft-dock-head">
                <span class="title"><x-filament::icon icon="heroicon-o-sparkles" /> <span>{{ $texts['title'] }}</span></span>
                <x-filament::icon-button icon="heroicon-m-x-mark" color="gray" size="sm" :label="__('assistant.chat.close')" x-on:click="open = false" data-assistant-dock-close />
            </div>

            {{-- Neuer Schlüssel je Nachricht: Alpine startet neu und scrollt zur neuesten. --}}
            <div class="saft-dock-body" wire:key="assistant-dock-{{ $assistant['name'] }}-{{ count($entries) }}-{{ $working ? 'w' : 'i' }}"
                 x-data x-init="$nextTick(() => { $el.scrollTop = $el.scrollHeight })" data-assistant-dock-messages
                 @if ($working) wire:poll.2s="pollAssistant" @endif>
                @if ($entries === [])
                    <p class="saft-help-note" data-assistant-dock-intro>{{ $texts['intro'] }}</p>
                    {{-- Erste Frage als Knopf (Antrag prüfen, B-051 P6b.2b): Erst der Klick schickt etwas an das Modell. --}}
                    @if (($assistant['starter'] ?? null) !== null && ! $working)
                        <div class="saft-help-options">
                            <x-filament::button size="sm" icon="heroicon-m-sparkles" wire:click="explainRequest" wire:loading.attr="disabled" wire:target="explainRequest,askAssistant" data-assistant-dock-starter>
                                {{ $assistant['starter'] }}
                            </x-filament::button>
                        </div>
                    @endif
                @endif

                @foreach ($entries as $i => $entry)
                    @if ($entry['role'] === 'user')
                        <div class="saft-help-msg user" data-assistant-dock-entry="user">{{ $entry['text'] }}</div>
                    @elseif ($entry['kind'] === 'error')
                        <div class="saft-help-msg error" role="alert" data-assistant-dock-entry="error"><span class="text">{{ $entry['text'] }}</span></div>
                    @elseif ($entry['kind'] === 'question')
                        <div class="saft-help-msg assistant" data-assistant-dock-entry="question">
                            <strong>{{ __('assistant.question') }}</strong> <span class="text">{{ $entry['text'] }}</span>
                            @php($options = array_values((array) ($entry['meta']['options'] ?? [])))
                            {{-- Antworten der offenen Rückfrage als Knöpfe wie im Chat (B-252); „Ja, so machen“ nur ohne Auswahl. --}}
                            @if ($i === $last && $assistant['awaits'])
                                <div class="saft-help-options">
                                    @forelse ($options as $option)
                                        <x-filament::button size="sm" color="gray" wire:click="answerAssistant({{ \Illuminate\Support\Js::from($option) }})" wire:loading.attr="disabled" wire:target="askAssistant,confirmAssistant,answerAssistant" data-assistant-dock-answer>
                                            {{ $option }}
                                        </x-filament::button>
                                    @empty
                                        <x-filament::button size="sm" icon="heroicon-m-check" wire:click="confirmAssistant" wire:loading.attr="disabled" wire:target="askAssistant,confirmAssistant" data-assistant-confirm>
                                            {{ __('assistant.chat.confirm') }}
                                        </x-filament::button>
                                    @endforelse
                                </div>
                            @elseif ($options !== [])
                                <ul data-assistant-dock-options>
                                    @foreach ($options as $option)
                                        <li>{{ $option }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @else
                        <div @class(['saft-help-msg assistant', 'applied' => $entry['meta']['applied'] ?? false]) data-assistant-dock-entry="{{ ($entry['meta']['applied'] ?? false) ? 'applied' : 'answer' }}">
                            @if (isset($entry['html']))
                                <div class="saft-help-answer">{!! $entry['html'] !!}</div>
                            @else
                                <span class="text">{{ $entry['text'] }}</span>
                            @endif
                            @if (($entry['meta']['lines'] ?? []) !== [])
                                <ul data-assistant-dock-lines>
                                    @foreach ($entry['meta']['lines'] as $line)
                                        {{-- Zeile mit Tiefe (Zusammenfassung eines Laufs): eingerückt, ohne Punkt. --}}
                                        @if (is_array($line))
                                            <li @class(['saft-dock-depth' => $line['depth'] > 0]) style="margin-inline-start: {{ $line['depth'] * 1 }}rem">{{ $line['text'] }}</li>
                                        @else
                                            <li>{{ $line }}</li>
                                        @endif
                                    @endforeach
                                </ul>
                            @endif
                            {{-- Vorgeschlagene Begründung in den Dialog „Antrag ablehnen“ (B-051 P6b.2b); die Person bestätigt dort. --}}
                            @if ($i === ($assistant['reply'] ?? null))
                                <div class="saft-help-options">
                                    <x-filament::button size="sm" color="gray" icon="heroicon-m-pencil-square" wire:click="useAssistantReply" wire:loading.attr="disabled" wire:target="useAssistantReply" data-assistant-dock-reply>
                                        {{ __('processes.ui.review_assistant.use_reply') }}
                                    </x-filament::button>
                                </div>
                            @endif
                            @if ($i === $assistant['pending'])
                                <div class="saft-help-options">
                                    <x-filament::button size="sm" color="success" icon="heroicon-m-check" wire:click="applyAssistant" wire:loading.attr="disabled" wire:target="applyAssistant" data-assistant-apply>
                                        {{ $assistant['apply'] ?? __('assistant.chat.apply') }}
                                    </x-filament::button>
                                </div>
                            @endif
                        </div>
                    @endif
                @endforeach

                @if ($working)
                    <div class="saft-help-note" style="display: flex; align-items: center; gap: .5rem" data-assistant-dock-working>
                        <x-filament::loading-indicator class="h-4 w-4" style="width: 1rem; height: 1rem" />
                        {{ $assistant['working_text'] ?? __('assistant.working') }}
                    </div>
                @else
                    <div wire:loading.flex wire:target="askAssistant,confirmAssistant,answerAssistant" class="saft-help-note" style="align-items: center; gap: .5rem" data-assistant-dock-working>
                        <x-filament::loading-indicator class="h-4 w-4" style="width: 1rem; height: 1rem" />
                        {{ __('assistant.working') }}
                    </div>
                @endif
            </div>

            {{-- Kein <form>: Bei Tabellen und Vorlagen steht das Fenster im Formular der Seite, Enter darf es nicht absenden. --}}
            <div class="saft-dock-foot saft-help-input">
                @if ($assistant['error'])
                    <p style="color: var(--danger-600); font-size: .85rem" role="alert" data-assistant-dock-error>{{ $assistant['error'] }}</p>
                @endif
                {{-- Der Antrag ist entschieden: Das Gespräch bleibt lesbar, neue Fragen gehen nicht mehr. --}}
                @if (($assistant['closed'] ?? null) !== null)
                    <p class="saft-help-note" data-assistant-dock-closed>{{ $assistant['closed'] }}</p>
                @else
                <textarea wire:model="assistantPrompt" rows="3"
                          maxlength="2000"
                          placeholder="{{ $assistant['awaits'] ? __($openOptions ? 'assistant.chat.placeholder_option' : 'assistant.chat.placeholder_answer') : ($entries === [] ? $texts['placeholder'] : $texts['placeholder_followup']) }}"
                          aria-label="{{ $texts['title'] }}"
                          x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.askAssistant() }"
                          data-assistant-dock-input></textarea>
                <div class="row">
                    <x-filament::button size="sm" icon="heroicon-m-paper-airplane" wire:click="askAssistant" wire:loading.attr="disabled" wire:target="askAssistant,confirmAssistant,answerAssistant" :disabled="$working" data-assistant-dock-submit>{{ $assistant['submit'] }}</x-filament::button>
                    @if ($assistant['undo'])
                        <x-filament::button size="sm" color="gray" icon="heroicon-m-arrow-uturn-left" wire:click="undoAssistant" data-assistant-dock-undo>{{ __('assistant.chat.undo') }}</x-filament::button>
                    @endif
                    <span class="spacer"></span>
                    @if ($entries !== [] && ! $working)
                        <x-filament::button size="sm" color="gray" icon="heroicon-m-plus" wire:click="resetAssistant" data-assistant-dock-reset>{{ __('assistant.new_conversation') }}</x-filament::button>
                    @endif
                </div>
                <p class="saft-help-note">{{ __('assistant.remaining', ['count' => $texts['remaining']]) }} {{ $texts['privacy'] }}</p>
                @endif
            </div>
        </aside>
    </div>
@endif
