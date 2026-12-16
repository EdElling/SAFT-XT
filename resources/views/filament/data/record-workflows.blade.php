{{-- Abschnitt „Workflows“ am Datensatz (B-272 W1, App\DynamicData\Ui\RecordWorkflows): laufende mit Zustand und Zuständigen, abgeschlossene mit Ergebnis; „Zurückziehen“ je laufender Instanz, wo erlaubt. --}}
<div class="saft-record-workflows" data-record-workflows>
    <style>
        .saft-record-workflows { font-size: .875rem; }
        .saft-record-workflows table { width: 100%; border-collapse: collapse; }
        .saft-record-workflows th, .saft-record-workflows td { text-align: left; padding: .5rem .75rem; border-bottom: 1px solid var(--gray-200); vertical-align: top; }
        .dark .saft-record-workflows th, .dark .saft-record-workflows td { border-color: var(--gray-700); }
        .saft-record-workflows th { font-weight: 500; color: var(--gray-500); }
        .saft-record-workflows .muted { color: var(--gray-500); }
        .saft-record-workflows .withdraw { width: 1%; text-align: right; }
        .saft-record-workflows h4 { font-weight: 600; margin: .75rem 0 .25rem; }
        .saft-record-workflows a { text-decoration: underline; }
    </style>

    @php($open = array_values(array_filter($rows, fn (array $row): bool => $row['open'])))
    @php($done = array_values(array_filter($rows, fn (array $row): bool => ! $row['open'])))

    @if ($rows === [])
        <p class="muted">{{ __('processes.record.empty') }}</p>
    @endif

    @if ($open !== [])
        <h4>{{ __('processes.record.running') }}</h4>
        <table>
            <thead>
                <tr>
                    <th>{{ __('processes.record.name') }}</th>
                    <th>{{ __('processes.record.status') }}</th>
                    <th>{{ __('processes.record.assigned') }}</th>
                    <th>{{ __('processes.record.started_by') }}</th>
                    <th class="withdraw"><span class="sr-only">{{ __('processes.record.withdraw') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($open as $row)
                    <tr data-workflow="{{ $row['id'] }}">
                        <td>
                            @if ($row['url'])
                                <a href="{{ $row['url'] }}">{{ $row['name'] }}</a>
                            @else
                                {{ $row['name'] }}
                            @endif
                        </td>
                        <td>{{ $row['status'] }} <span class="muted">({{ __('processes.record.since', ['since' => $row['since']]) }})</span></td>
                        <td>
                            {{ $row['assigned'] !== '' ? $row['assigned'] : '–' }}
                            @if ($row['task'])
                                · <a href="{{ $row['task'] }}">{{ __('processes.record.open_task') }}</a>
                            @endif
                        </td>
                        <td class="muted">{{ $row['started'] }}</td>
                        <td class="withdraw">
                            @if ($row['withdraw'])
                                <x-filament::button
                                    color="danger"
                                    size="xs"
                                    outlined
                                    wire:click="mountAction('{{ $action }}', { instance: {{ $row['id'] }} })"
                                    data-workflow-withdraw="{{ $row['id'] }}"
                                >{{ __('processes.record.withdraw') }}</x-filament::button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($done !== [])
        <h4>{{ __('processes.record.finished') }}</h4>
        <table>
            <thead>
                <tr>
                    <th>{{ __('processes.record.name') }}</th>
                    <th>{{ __('processes.record.result') }}</th>
                    <th>{{ __('processes.record.started_by') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($done as $row)
                    <tr data-workflow="{{ $row['id'] }}">
                        <td>
                            @if ($row['url'])
                                <a href="{{ $row['url'] }}">{{ $row['name'] }}</a>
                            @else
                                {{ $row['name'] }}
                            @endif
                        </td>
                        <td>{{ $row['result'] }}</td>
                        <td class="muted">{{ $row['started'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
