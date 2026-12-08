{{-- Karte eines Werkzeugergebnisses im Chat (ARCHITECTURE Nr. 53): Titel, genaue Zahl für die Person, Sprunglink mit den heutigen Rechten; bei einem Lauf sein heutiger Zustand. --}}
<div class="saft-help-card" data-assistant-card="{{ $id }}">
    <div class="saft-help-card-title">{{ $title }}</div>
    @if ($status !== null)
        <div><x-filament::badge :color="$statusColor" style="display: inline-flex;" data-assistant-card-status="{{ $status }}">{{ __('processes.status.'.$status) }}</x-filament::badge></div>
    @endif
    @if ($number !== null)
        <div class="saft-help-card-number" data-assistant-card-number>{{ $exact ? \Illuminate\Support\Number::format($number, locale: app()->getLocale()) : __('assistant_chat.cards.at_most', ['count' => \Illuminate\Support\Number::format($number, locale: app()->getLocale())]) }}</div>
    @endif
    @if ($url !== null)
        <a href="{{ $url }}" data-assistant-card-link>{{ $linkLabel }}</a>
    @else
        <span class="saft-help-note" data-assistant-card-nolink>{{ __('assistant_chat.cards.no_link') }}</span>
    @endif
</div>
