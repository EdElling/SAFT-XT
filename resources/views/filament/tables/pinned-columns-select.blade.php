{{-- Auswahl „Fixieren bis Spalte“ im Spaltenmenü (B-257, PinsTableColumns), über Filaments Knopf „Spalten anwenden“.
     Steht im Alpine-Bereich filamentTableColumnManager: Die Namen folgen dem Stand des Menüs (deferredColumns). Wirksam
     wird die Auswahl erst mit dem Knopf. data-saved trägt den gespeicherten Wert; ändert er sich (auch durch „Ansicht
     zurücksetzen“), folgt die Auswahl. Nicht per wire:key neu aufbauen: Filament schliesst das Menü über den Knopf darin.
     Variablen: $applyButton (Action), $pinned (int), $max (int). --}}
<div
    data-saved="{{ $pinned }}"
    class="saft-pin-choice"
    x-data="{
        pinned: '{{ $pinned }}',
        names() {
            return this.deferredColumns
                .filter((column) => ! column.isHidden && column.isToggled)
                .slice(0, {{ $max }})
                .map((column) => this.getColumnLabel(column))
        },
        init() {
            new MutationObserver(() => this.pinned = this.$root.dataset.saved).observe(this.$root, { attributeFilter: ['data-saved'] })
            this.$root.closest('.fi-ta-col-manager')?.querySelector('.fi-ta-col-manager-header')?.addEventListener('click', (event) => {
                if (event.target.closest('button')) this.pinned = '0'
            })
        },
    }"
>
    <label class="saft-pin-label">
        <span>{{ __('data.pin_columns.label') }}</span>
        <x-filament::input.wrapper>
            <x-filament::input.select x-model="pinned" data-saft-pin-select>
                <option value="0">{{ __('data.pin_columns.none') }}</option>
                @for ($number = 1; $number <= $max; $number++)
                    <option value="{{ $number }}" x-text="names()[{{ $number - 1 }}] ? '{{ $number }} – ' + names()[{{ $number - 1 }}] : '{{ $number }}'">{{ $number }}</option>
                @endfor
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </label>
    <div x-on:click.capture="if (pinned !== $root.dataset.saved) $wire.pinTableColumns(Number(pinned))">{{ $applyButton }}</div>
</div>
