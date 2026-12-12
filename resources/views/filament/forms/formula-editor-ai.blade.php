{{--
    Antwort der KI-Hilfe im Formeleditor (B-267): der Satz in Worten zu einem Vorschlag, die Erklärung einer Formel,
    eine Rückfrage oder ein Fehler. Text des Modells, immer als Text ausgegeben.

    $kind: 'formula'|'explanation'|'question'|'error'|null (null = nichts zeigen)
    $note: string
--}}
@if ($kind !== null && filled($note))
    @php($color = $kind === 'error' ? 'var(--danger-600)' : 'var(--gray-700)')
    <div data-formula-ai="{{ $kind }}"
        style="border-left: 3px solid var(--primary-400); padding: .35rem .75rem; font-size: .875rem; display: flex; flex-direction: column; gap: .15rem">
        <p style="font-size: .75rem; font-weight: 600; color: var(--gray-500)">{{ __('formula.ai.kinds.'.$kind) }}</p>
        <p style="color: {{ $color }}; white-space: pre-line" @class(['dark:!text-gray-300' => $kind !== 'error'])>{{ $note }}</p>
    </div>
@endif
