@if (filled($detail ?? null))
    <details style="margin-top: .15rem;">
        <summary style="cursor: pointer; color: var(--flow-muted);">{{ __('processes.summary.select_detail') }}</summary>
        <code style="display: block; white-space: pre-wrap; margin-top: .25rem; text-align: start;">{{ $detail }}</code>
    </details>
@endif
