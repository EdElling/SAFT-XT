{{-- Inhalt des Dialogs „Freigeben“: deklarierte Wirkung und fehlende Rechte der freigebenden Person (Nr. 49). --}}
<div data-process-approve style="font-size: .875rem; display: flex; flex-direction: column; gap: .75rem; text-align: left;">
    <div>
        <p style="font-weight: 600;">{{ __('processes.ui.approve.effect') }}</p>
        @include('filament.processes.effect', ['entries' => $entries, 'targets' => $targets])
    </div>
    @if ($missing !== [])
        <div data-approve-missing style="color: var(--danger-600);">
            <p style="font-weight: 600;">{{ __('processes.ui.approve.missing') }}</p>
            <ul style="margin: 0; padding-left: 1.25rem; list-style: disc;">
                @foreach ($missing as $right)
                    <li>{{ $right }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
