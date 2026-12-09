{{-- „Assistent · Daten“ (App\Livewire\AssistantChat): Sitzungen eingeklappt, Verlauf mit Schritten und Rückfragen, Eingabe. --}}
<div class="saft-help saft-help-compact" data-assistant-chat @if ($working) wire:poll.2s="poll" @endif>
    @include('livewire.partials.chat-style')

    @if (! $available)
        <p class="saft-help-note" data-assistant-unavailable>{{ __('assistant_chat.unavailable') }}</p>
    @else
        <details class="saft-help-list" data-assistant-sessions>
            <summary style="cursor: pointer">{{ __('assistant_chat.sessions') }} ({{ $conversations->count() }})</summary>
            @include('livewire.partials.help-conversations')
        </details>

        <div class="saft-help-chat">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: .5rem">
                <strong style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap">{{ $current?->title ?? __('assistant_chat.new') }}</strong>
                @if ($current)
                    <x-filament::button size="xs" color="gray" icon="heroicon-m-plus" wire:click="newConversation" data-assistant-new>{{ __('assistant_chat.new') }}</x-filament::button>
                @endif
            </div>

            @if ($messages === [])
                <p class="saft-help-note" data-assistant-intro>{{ __('assistant_chat.intro') }}</p>
            @endif

            @foreach ($messages as $message)
                @if ($message['role'] === 'user')
                    <div class="saft-help-msg user" data-assistant-question>{{ $message['text'] }}</div>
                @elseif ($message['role'] === 'error')
                    <div class="saft-help-msg error" role="alert" data-assistant-error>{{ $message['text'] }}</div>
                    @isset($message['html'])
                        <div class="saft-help-msg assistant" data-assistant-error-cards>{!! $message['html'] !!}</div>
                    @endisset
                @else
                    <div class="saft-help-msg assistant" data-assistant-answer>
                        @if (($message['steps'] ?? []) !== [])
                            <div class="saft-help-steps" data-assistant-steps>
                                @foreach ($message['steps'] as $step)
                                    <span>{{ $step }}</span>
                                @endforeach
                            </div>
                        @endif
                        @isset($message['html'])
                            {!! $message['html'] !!}
                        @endisset
                        @isset($message['question'])
                            <p data-assistant-ask><strong>{{ $message['question'] }}</strong></p>
                            @if (($message['active'] ?? false) && ($message['options'] ?? []) !== [])
                                <div class="saft-help-options">
                                    @foreach ($message['options'] as $option)
                                        <x-filament::button size="sm" color="gray" wire:click="answer({{ \Illuminate\Support\Js::from($option) }})" data-assistant-option>{{ $option }}</x-filament::button>
                                    @endforeach
                                </div>
                            @elseif (($message['active'] ?? false) && $openQuestion === [])
                                <div class="saft-help-options">
                                    <x-filament::button size="sm" icon="heroicon-m-check" wire:click="confirm" data-assistant-confirm>{{ __('assistant.chat.confirm') }}</x-filament::button>
                                </div>
                            @endif
                        @endisset
                    </div>
                @endif
            @endforeach

            @if ($working)
                <div class="saft-help-note" style="display: flex; align-items: center; gap: .5rem" data-assistant-working>
                    <x-filament::loading-indicator class="h-4 w-4" style="width: 1rem; height: 1rem" />
                    {{ $progress }}
                </div>
            @endif

            @if ($error)
                <p style="color: var(--danger-600)" role="alert" data-assistant-input-error>{{ $error }}</p>
            @endif

            <form class="saft-help-input" wire:submit="ask" style="display: flex; flex-direction: column; gap: .5rem">
                <textarea wire:model="question"
                          maxlength="{{ \App\Ai\Agent\DataAssistant::MAX_QUESTION }}"
                          placeholder="{{ $openQuestion === [] ? __('assistant.chat.placeholder_answer') : __('assistant_chat.placeholder') }}"
                          aria-label="{{ __('assistant_chat.placeholder') }}"
                          @disabled($working)
                          x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $el.form.requestSubmit() }"
                          data-assistant-input></textarea>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: .75rem">
                    <span class="saft-help-note">{{ __('assistant_chat.disclaimer') }}</span>
                    <x-filament::button type="submit" icon="heroicon-m-paper-airplane" :disabled="$working" wire:loading.attr="disabled" wire:target="ask" data-assistant-send>{{ $openQuestion !== null ? __('assistant.chat.answer') : __('assistant_chat.send') }}</x-filament::button>
                </div>
            </form>
        </div>
    @endif
    <x-filament-actions::modals />
</div>
