{{-- Zusammenfassung in Sätzen (ProcessSummary), eingerückt nach Verschachtelung; die Bedingung der Auswahl eingeklappt. --}}
<div data-process-summary style="font-size: .875rem;">
    @forelse ($lines as $line)
        <div style="margin: .15rem 0 .15rem {{ $line['depth'] * 1.5 }}rem;">
            <p>{{ $line['text'] }}</p>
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
