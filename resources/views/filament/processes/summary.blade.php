{{-- Zusammenfassung in Sätzen (ProcessSummary), eingerückt nach Verschachtelung; die Bedingung der Auswahl eingeklappt.
    `problems` je Zeile (App\Filament\Concerns\RunsOnce): Die Zeile ist markiert, die Gründe stehen direkt darunter. --}}
<div data-process-summary style="font-size: .875rem;">
    @forelse ($lines as $line)
        <div style="margin: .15rem 0 .15rem {{ $line['depth'] * 1.5 }}rem;">
            @if (($line['problems'] ?? []) === [])
                <p>{{ $line['text'] }}</p>
            @else
                <div data-summary-problem style="border-inline-start: 3px solid var(--danger-600); padding-inline-start: .6rem;">
                    <p style="font-weight: 600;">{{ $line['text'] }}</p>
                    @foreach ($line['problems'] as $problem)
                        <p style="color: var(--danger-600);">{{ $problem }}</p>
                    @endforeach
                </div>
            @endif
            @isset($line['detail'])
                <details data-summary-detail style="margin-top: .15rem;">
                    <summary style="cursor: pointer; color: var(--gray-500);">{{ __('processes.summary.select_detail') }}</summary>
                    <code style="display: block; white-space: pre-wrap; margin-top: .25rem;">{{ $line['detail'] }}</code>
                </details>
            @endisset
        </div>
    @empty
        <p style="color: var(--gray-500);">–</p>
    @endforelse
</div>
