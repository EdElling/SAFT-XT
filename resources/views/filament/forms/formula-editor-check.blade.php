{{--
    Prüfung im Formeleditor: in Ordnung (grün), Fehler mit Stelle (rot) oder Hinweis (grau); darunter das Ergebnis für
    einen Beispiel-Datensatz (Sammeländerung).

    $check:  array{state: 'ok'|'error'|'info', message: string}
    $sample: ?string
--}}
@php($color = match ($check['state']) { 'ok' => 'var(--success-600)', 'error' => 'var(--danger-600)', default => 'var(--gray-500)' })
<div data-formula-check="{{ $check['state'] }}" style="display: flex; flex-direction: column; gap: .25rem; font-size: .875rem">
    @php($icon = match ($check['state']) { 'ok' => '✔ ', 'error' => '✖ ', default => '' })
    <p style="color: {{ $color }}; white-space: pre-line">{{ $icon.$check['message'] }}</p>
    @if (filled($sample))
        <p data-formula-sample style="color: var(--gray-700)" class="dark:!text-gray-300">{{ $sample }}</p>
    @endif
</div>
