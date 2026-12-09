{{-- Hilfe-Assistent: Unterhaltungen links (im seitlichen Fenster eingeklappt), Verlauf und Eingabe rechts. --}}
<div class="saft-help @if ($compact) saft-help-compact @endif" data-help-assistant>
    @include('livewire.partials.chat-style')

    @if (! $available)
        <p class="saft-help-note" data-help-unavailable>{{ __('help.unavailable') }}</p>
    @else
        @if ($compact)
            <details class="saft-help-list" data-help-conversations>
                <summary style="cursor: pointer">{{ __('help.conversations') }} ({{ $conversations->count() }})</summary>
                @include('livewire.partials.help-conversations')
            </details>
        @else
            <nav class="saft-help-list" aria-label="{{ __('help.conversations') }}" data-help-conversations>
                <x-filament::button size="sm" color="gray" icon="heroicon-m-plus" wire:click="newConversation" data-help-new>{{ __('help.new') }}</x-filament::button>
                @include('livewire.partials.help-conversations')
            </nav>
        @endif

        <div class="saft-help-chat">
            @if ($compact)
                <div style="display: flex; justify-content: space-between; align-items: center; gap: .5rem">
                    <strong style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap">{{ $current?->title ?? __('help.new') }}</strong>
                    @if ($current)
                        <x-filament::button size="xs" color="gray" icon="heroicon-m-plus" wire:click="newConversation" data-help-new>{{ __('help.new') }}</x-filament::button>
                    @endif
                </div>
            @endif

            @if ($messages === [])
                <p class="saft-help-note" data-help-intro>{{ __('help.intro') }}</p>
            @endif

            @foreach ($messages as $message)
                @if ($message['role'] === 'user')
                    <div class="saft-help-msg user" data-help-question>{{ $message['text'] }}</div>
                @else
                    <div class="saft-help-msg assistant" data-help-answer>{!! $message['html'] !!}</div>
                @endif
            @endforeach

            <div wire:loading.flex wire:target="ask" class="saft-help-note" style="align-items: center; gap: .5rem" data-help-thinking>
                <x-filament::loading-indicator class="h-4 w-4" style="width: 1rem; height: 1rem" />
                {{ __('help.thinking') }}
            </div>

            @if ($error)
                <p style="color: var(--danger-600)" role="alert" data-help-error>{{ $error }}</p>
            @endif

            <form class="saft-help-input" wire:submit="ask" style="display: flex; flex-direction: column; gap: .5rem">
                <textarea wire:model="question"
                          maxlength="{{ \App\Help\HelpAssistant::MAX_QUESTION }}"
                          placeholder="{{ __('help.placeholder') }}"
                          aria-label="{{ __('help.placeholder') }}"
                          x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $el.form.requestSubmit() }"
                          x-on:focus="if ($el.value === @js(__('help.prefill'))) $el.select()"
                          data-help-input></textarea>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: .75rem">
                    <span class="saft-help-note">{{ __('help.disclaimer') }}</span>
                    <x-filament::button type="submit" icon="heroicon-m-paper-airplane" wire:loading.attr="disabled" wire:target="ask" data-help-send>{{ __('help.send') }}</x-filament::button>
                </div>
            </form>
        </div>
    @endif
    <x-filament-actions::modals />
</div>
