{{--
    Bausteine des Formeleditors (App\Filament\Forms\Components\FormulaEditor): Gruppen mit Feldern (Liste mit Datentyp)
    bzw. Rechenzeichen und Funktionen (Knöpfe). Die Suche filtert im Browser; ein Klick fügt an der Schreibmarke der
    Formel im selben Dialog ein; zeigt die Maus auf einen Baustein, erscheint seine Erklärung rechts (Ereignis
    saft-formula-tip, formula-editor-explain).

    $groups: list<array{label: string, items: list<array{label: string, insert: string, title?: string, detail?: string}>, chips?: bool, open?: bool}>
    Anfangs offen sind nur Gruppen mit open (Rechenzeichen, Funktionen); bei einer Suche alle.
--}}
<style>
    .saft-fe-group { display: flex; gap: .3rem; align-items: baseline; width: 100%; text-align: left; font-size: .8rem; font-weight: 600; color: var(--gray-700); }
    .saft-fe-chip { font-family: ui-monospace, monospace; font-size: .8rem; padding: .05rem .5rem; border: 1px solid var(--gray-300); border-radius: .25rem; background: var(--gray-50); }
    .saft-fe-chip:hover { background: var(--primary-50); border-color: var(--primary-400); }
    .saft-fe-row { display: flex; justify-content: space-between; gap: .5rem; font-size: .8rem; padding: .15rem .4rem; border-radius: .25rem; text-align: left; }
    .saft-fe-row:hover { background: var(--gray-100); }
    .saft-fe-detail { color: var(--gray-500); white-space: nowrap; }
    .dark .saft-fe-group { color: var(--gray-300); }
    .dark .saft-fe-chip { background: rgb(255 255 255 / .05); border-color: rgb(255 255 255 / .1); }
    .dark .saft-fe-chip:hover, .dark .saft-fe-row:hover { background: rgb(255 255 255 / .1); }
</style>
@php($all = collect($groups)->flatMap(static fn (array $g): array => array_map(static fn (array $i): string => $i['label'].' '.$i['insert'].' '.($i['title'] ?? ''), $g['items']))->values()->all())
<div
    data-formula-blocks
    x-data="{
        q: '',
        all: @js($all),
        closed: @js(collect($groups)->map(static fn (array $g): bool => ! ($g['open'] ?? false))->all()),
        term() {
            return this.q.trim().toLowerCase()
        },
        matches(text) {
            const term = this.term()

            return term === '' || text.toLowerCase().includes(term)
        },
        tip(label, title) {
            window.dispatchEvent(new CustomEvent('saft-formula-tip', { detail: { label, title } }))
        },
        insert(text, label, title) {
            const input = $el.closest('.fi-modal-window')?.querySelector('textarea[data-formula-editor-input]')

            if (! input) return

            const start = input.selectionStart ?? input.value.length
            const end = input.selectionEnd ?? start
            input.value = input.value.slice(0, start) + text + input.value.slice(end)
            input.dispatchEvent(new Event('input', { bubbles: true }))
            input.focus()
            input.setSelectionRange(start + text.length, start + text.length)
            this.tip(label, title)
        },
    }"
    style="display: flex; flex-direction: column; gap: .6rem"
>
    <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
        <x-filament::input type="search" x-model.debounce.150ms="q" :placeholder="__('formula.editor.search')" />
    </x-filament::input.wrapper>

    <div style="max-height: 55vh; overflow-y: auto; display: flex; flex-direction: column; gap: .5rem; padding-right: .25rem">
        @foreach ($groups as $index => $group)
            @php($texts = array_map(static fn (array $i): string => $i['label'].' '.$i['insert'].' '.($i['title'] ?? ''), $group['items']))
            <div wire:key="formula-group-{{ $index }}" x-show="@js($texts).some((t) => matches(t))">
                <button type="button" x-on:click="closed[{{ $index }}] = ! closed[{{ $index }}]"
                    class="saft-fe-group">
                    <span x-text="closed[{{ $index }}] && term() === '' ? '▸' : '▾'"></span>
                    <span>{{ $group['label'] }}</span>
                </button>
                <div x-show="! closed[{{ $index }}] || term() !== ''"
                    @if ($group['chips'] ?? false)
                        style="display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .3rem"
                    @else
                        style="display: flex; flex-direction: column; margin-top: .2rem"
                    @endif
                >
                    @foreach ($group['items'] as $item)
                        <button type="button"
                            data-formula-block="{{ $item['insert'] }}"
                            x-show="matches(@js($texts[$loop->index]))"
                            x-on:click="insert(@js($item['insert']), @js($item['label']), @js($item['title'] ?? $item['insert']))"
                            x-on:mouseenter="tip(@js($item['label']), @js($item['title'] ?? $item['insert']))"
                            @if ($group['chips'] ?? false)
                                class="saft-fe-chip"
                            @else
                                class="saft-fe-row"
                            @endif
                        >
                            <span>{{ $item['label'] }}</span>
                            @if (filled($item['detail'] ?? null))
                                <span class="saft-fe-detail">{{ $item['detail'] }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        @endforeach
        <p x-show="term() !== '' && ! all.some((t) => matches(t))"
            style="font-size: .8rem; color: var(--gray-500)">{{ __('formula.editor.no_match') }}</p>
    </div>
</div>
