{{-- Dialog „Einmal ausführen“ (App\Filament\Concerns\RunsOnce): was die Ausführung verhindert bzw. was für sie entfällt.
    `$problems` sind nur Gründe ohne passende Zeile; die anderen stehen in der Zusammenfassung darunter. --}}
<div style="font-size: .875rem;" data-run-once>
    @if ($blocked)
        <p style="font-weight: 600; color: var(--danger-600);">{{ __('processes.ui.once.problems') }}</p>
        @if ($problems !== [])
            <ul style="list-style: disc; padding-left: 1.25rem; margin-top: .25rem;" data-run-once-problems>
                @foreach ($problems as $problem)
                    <li>{{ $problem }}</li>
                @endforeach
            </ul>
        @endif
    @else
        <p style="font-weight: 600;">{{ __('processes.ui.once.dropped') }}</p>
        <ul style="list-style: disc; padding-left: 1.25rem; margin-top: .25rem;" data-run-once-dropped>
            @foreach ($dropped as $part)
                <li>{{ __('processes.ui.once.drop_'.$part) }}</li>
            @endforeach
        </ul>
    @endif
</div>
