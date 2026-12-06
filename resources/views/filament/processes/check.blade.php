{{-- Prüfergebnis einer Definition (ProcessDefinitionForm::check): JSON-Fehler oder Fehler und Warnungen mit Pfad. --}}
<div data-process-check style="font-size: .875rem; display: flex; flex-direction: column; gap: .5rem;">
    @if (! $app)
        <p style="color: var(--gray-500);">{{ __('processes.ui.check.no_app') }}</p>
    @elseif ($json !== null)
        <p style="color: var(--danger-600);" data-check-json>{{ __('processes.ui.check.json_invalid', ['message' => $json]) }}</p>
    @elseif ($errors === [] && $warnings === [])
        <p style="color: var(--success-600);" data-check-ok>{{ __('processes.ui.check.ok') }}</p>
    @else
        @foreach ([['danger', $errors, 'error'], ['warning', $warnings, 'warning']] as [$color, $items, $kind])
            @if ($items !== [])
                <ul style="list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: .25rem;">
                    @foreach ($items as $item)
                        <li data-check-{{ $kind }} data-path="{{ $item['path'] }}">
                            <x-filament::badge :color="$color" style="display: inline-flex;">{{ __('processes.ui.check.'.$kind) }}</x-filament::badge>
                            <code style="margin: 0 .25rem;">{{ $item['path'] }}</code>
                            {{ $item['message'] }}
                        </li>
                    @endforeach
                </ul>
            @endif
        @endforeach
    @endif
</div>
