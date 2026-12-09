{{-- Liste der gespeicherten Unterhaltungen (Hilfe-Assistent). --}}
@forelse ($conversations as $conversation)
    <div @class(['item', 'active' => $conversation->id === $conversationId]) wire:key="help-conversation-{{ $conversation->id }}">
        <button type="button" class="open" wire:click="open({{ $conversation->id }})" title="{{ $conversation->title }}" data-help-open="{{ $conversation->id }}">{{ $conversation->title }}</button>
        {{ ($this->deleteConversationAction)(['id' => $conversation->id]) }}
    </div>
@empty
    <small>{{ __('help.none') }}</small>
@endforelse
@if ($retentionDays !== null)
    <small class="saft-help-note" data-help-retention>{{ __('help.retention', ['days' => $retentionDays]) }}</small>
@endif
