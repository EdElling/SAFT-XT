{{-- Auswahlkarte im Chat (B-051 P6a.1b, ARCHITECTURE Nr. 53): Treffer mit den heutigen Rechten der Person; ein Klick wählt, das Modell bekommt nur einen Verweis. --}}
<div class="saft-help-card" data-assistant-card="{{ $id }}" data-assistant-selection>
    <div class="saft-help-card-title">{{ $title }}</div>
    @if ($unavailable)
        <span class="saft-help-note" data-assistant-selection-unavailable>{{ __('assistant_chat.choice.unavailable') }}</span>
    @elseif ($chosen !== null)
        <div data-assistant-selection-chosen>{{ __('assistant_chat.choice.chosen', ['label' => $chosenLabel ?? __('assistant_chat.choice.not_visible')]) }}</div>
    @elseif (! $active)
        <span class="saft-help-note" data-assistant-selection-closed>{{ __('assistant_chat.choice.closed') }}</span>
    @elseif ($rows === [])
        <span class="saft-help-note" data-assistant-selection-empty>{{ __('assistant_chat.choice.empty', ['table' => $table]) }}</span>
    @else
        <div style="display: flex; flex-wrap: wrap; gap: .375rem; margin-top: .25rem">
            @foreach ($rows as $row)
                <x-filament::button size="xs" color="gray" wire:click="choose({{ \Illuminate\Support\Js::from($id) }}, {{ \Illuminate\Support\Js::from((string) $row['id']) }})" data-assistant-choice="{{ $row['id'] }}">{{ $row['label'] }}</x-filament::button>
            @endforeach
        </div>
        @if ($more)
            <span class="saft-help-note" data-assistant-selection-more>{{ __('assistant_chat.choice.more', ['count' => \App\Ai\RecordChoices::LIMIT]) }}</span>
        @endif
    @endif
</div>
