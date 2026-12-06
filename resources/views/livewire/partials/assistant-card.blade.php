{{-- Karte eines Werkzeugergebnisses im Chat (ARCHITECTURE Nr. 53): Titel, genaue Zahl für die Person, Sprunglink mit den heutigen Rechten. --}}
<div class="saft-help-card" data-assistant-card="{{ $id }}">
    <div class="saft-help-card-title">{{ $title }}</div>
    @if ($number !== null)
        <div class="saft-help-card-number" data-assistant-card-number>{{ $exact ? \Illuminate\Support\Number::format($number, locale: app()->getLocale()) : __('assistant_chat.cards.at_most', ['count' => \Illuminate\Support\Number::format($number, locale: app()->getLocale())]) }}</div>
    @endif
    @if ($url !== null)
        <a href="{{ $url }}" data-assistant-card-link>{{ __('assistant_chat.cards.open') }}</a>
    @else
        <span class="saft-help-note" data-assistant-card-nolink>{{ __('assistant_chat.cards.no_link') }}</span>
    @endif
</div>
