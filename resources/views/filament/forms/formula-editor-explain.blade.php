{{--
    Erklärung des Bausteins unter der Maus bzw. des zuletzt eingefügten (Ereignis saft-formula-tip aus
    formula-editor-blocks); darunter zugeklappt die Hilfe zu den Formeln der Stelle.

    $help: ?string
    $summary: Titel der zugeklappten Hilfe
--}}
<div style="display: flex; flex-direction: column; gap: .5rem">
    <div x-data="{ label: '', title: '' }"
        x-on:saft-formula-tip.window="label = $event.detail.label; title = $event.detail.title"
        style="border: 1px solid var(--gray-200); border-radius: .5rem; padding: .5rem .75rem; font-size: .85rem; min-height: 4.5rem"
        class="dark:!border-white/10">
        <p style="font-weight: 600; margin-bottom: .2rem">{{ __('formula.editor.explain') }}<span x-show="label !== ''" x-text="': ' + label"></span></p>
        <p x-show="title === ''" style="color: var(--gray-500)">{{ __('formula.editor.explain_empty') }}</p>
        <p x-show="title !== ''" x-text="title" style="font-family: ui-monospace, monospace; font-size: .8rem"></p>
    </div>
    @if (filled($help))
        @include('filament.components.formula-help', ['summary' => $summary, 'text' => $help])
    @endif
</div>
