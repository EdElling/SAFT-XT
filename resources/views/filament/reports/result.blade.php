{{-- Ergebnis einer Auswertung: Tabelle, Kreuztabelle, Diagramm (Chart.js über Filament), Kennzahl oder Zeitstrahl (B-244).
     Variablen: $result (?ReportResult), $problems (list<string>), $visual, $formatter, $chart (?array), $gantt (?array, GanttData),
     $links (Zeile => URL des Datensatzes), $linkRows (Zeilen und Balken verlinken; nicht in der Vorschau des Editors),
     $ganttControls (Raster und Beginn umschaltbar; die Livewire-Komponente hat ganttScale und ganttFrom), $compact (Dashboard). --}}
@php
    use Filament\Support\Facades\FilamentAsset;

    $links = ($linkRows ?? true) ? ($links ?? []) : [];
    $compact ??= false;
@endphp
<div class="saft-report" data-report-visual="{{ $visual }}">
    <style>
        .saft-report { display: flex; flex-direction: column; gap: .75rem; }
        .saft-report-scroll { overflow-x: auto; }
        .saft-report table { width: 100%; border-collapse: collapse; font-size: .875rem; }
        .saft-report th, .saft-report td { padding: .5rem .75rem; border-bottom: 1px solid var(--gray-200); text-align: start; white-space: nowrap; }
        .saft-report th { font-weight: 600; color: var(--gray-950); background: var(--gray-50); }
        .saft-report td.num, .saft-report th.num { text-align: end; font-variant-numeric: tabular-nums; }
        .saft-report .note { font-size: .875rem; color: var(--gray-600); }
        .saft-report .errors { border: 1px solid var(--danger-300, #fca5a5); background: var(--danger-50, #fef2f2); color: var(--danger-800, #991b1b); border-radius: .5rem; padding: .75rem 1rem; }
        .saft-report .errors ul { list-style: disc; padding-inline-start: 1.25rem; margin: .25rem 0 0; }
        .saft-report .kpi { font-size: 2.5rem; font-weight: 700; line-height: 1.1; color: var(--gray-950); }
        .saft-report .kpi-label { color: var(--gray-600); }
        .saft-report .chart { position: relative; height: 22rem; }
        .saft-report tr[data-record-link] { cursor: pointer; }
        .saft-report tr[data-record-link]:hover td { background: var(--gray-50); }
        .saft-report td a.record-link { color: inherit; text-decoration: none; }
        .saft-report td a.record-link:hover, .saft-report td a.record-link:focus-visible { text-decoration: underline; }
        .dark .saft-report tr[data-record-link]:hover td { background: color-mix(in oklab, var(--gray-800) 50%, transparent); }
        {{-- Zeitstrahl (B-244) --}}
        .saft-gantt { --gantt-row: 1.75rem; --gantt-line: var(--gray-200); --gantt-shade: color-mix(in oklab, var(--gray-200) 45%, transparent); --gantt-today: var(--danger-600, #dc2626); }
        .dark .saft-gantt { --gantt-line: var(--gray-700); --gantt-shade: color-mix(in oklab, var(--gray-700) 40%, transparent); --gantt-today: var(--danger-400, #f87171); }
        .saft-gantt .controls { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; font-size: .875rem; }
        .saft-gantt .controls .label { color: var(--gray-600); }
        .dark .saft-gantt .controls .label { color: var(--gray-400); }
        .saft-gantt table { table-layout: auto; }
        .saft-gantt td, .saft-gantt th { padding-block: 0; height: var(--gantt-row); }
        .saft-gantt th.axis, .saft-gantt td.track { position: relative; padding: 0; width: 100%; min-width: 28rem; }
        .saft-gantt.compact th.axis, .saft-gantt.compact td.track { min-width: 14rem; }
        .saft-gantt th.axis { height: 2rem; }
        .saft-gantt .tick { position: absolute; top: 0; bottom: 0; border-inline-start: 1px solid var(--gantt-line); }
        .saft-gantt th.axis .tick span { position: absolute; inset-inline-start: .25rem; top: 50%; transform: translateY(-50%); font-size: .75rem; font-weight: 500; white-space: nowrap; overflow: hidden; max-width: calc(100% - .3rem); }
        .saft-gantt .weekend { position: absolute; top: 0; bottom: 0; background: var(--gantt-shade); }
        .saft-gantt .today { position: absolute; top: 0; bottom: 0; border-inline-start: 2px solid var(--gantt-today); z-index: 2; }
        .saft-gantt th.axis .today span { position: absolute; top: 0; inset-inline-start: .15rem; font-size: .65rem; color: var(--gantt-today); font-weight: 600; }
        .saft-gantt .bar { position: absolute; top: .35rem; bottom: .35rem; border-radius: .25rem; z-index: 1; display: block; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        .saft-gantt .bar.clip-start { border-start-start-radius: 0; border-end-start-radius: 0; }
        .saft-gantt .bar.clip-end { border-start-end-radius: 0; border-end-end-radius: 0; }
        .saft-gantt .bar.open { -webkit-mask-image: linear-gradient(to right, #000 70%, rgba(0,0,0,.25)); mask-image: linear-gradient(to right, #000 70%, rgba(0,0,0,.25)); border-start-end-radius: 0; border-end-end-radius: 0; }
        .saft-gantt .bar.overdue { outline: 2px solid var(--gantt-today); outline-offset: 1px; }
        .saft-gantt a.bar:hover, .saft-gantt a.bar:focus-visible { filter: brightness(1.15); outline: 2px solid var(--primary-500); outline-offset: 1px; }
        .saft-gantt .diamond { position: absolute; top: 50%; width: .7rem; height: .7rem; transform: translate(-50%, -50%) rotate(45deg); z-index: 3; border: 2px solid var(--gray-950); background: var(--gray-50); print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        .dark .saft-gantt .diamond { border-color: var(--gray-50); background: var(--gray-900); }
        .saft-gantt .diamond.end { background: currentColor; border-color: currentColor; }
        .saft-gantt .legend { display: flex; flex-wrap: wrap; gap: .25rem 1rem; font-size: .8125rem; align-items: center; }
        .saft-gantt .legend i { display: inline-block; width: .9rem; height: .6rem; border-radius: .15rem; vertical-align: middle; margin-inline-end: .3rem; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        .saft-gantt .legend i.diamond-sample { width: .55rem; height: .55rem; transform: rotate(45deg); border: 2px solid var(--gray-950); border-radius: 0; }
        .dark .saft-gantt .legend i.diamond-sample { border-color: var(--gray-50); }
        .saft-gantt .legend i.overdue-sample { outline: 2px solid var(--gantt-today); outline-offset: 1px; background: var(--gray-400); }
        .saft-gantt .undated h4 { font-size: .875rem; font-weight: 600; margin: .25rem 0; }
        .saft-gantt .undated ul { list-style: disc; padding-inline-start: 1.25rem; font-size: .875rem; }
        .saft-gantt .undated .check { color: var(--danger-700, #b91c1c); }
        .dark .saft-gantt .undated .check { color: var(--danger-400, #f87171); }
        @media print {
            .saft-gantt .controls { display: none; }
            .saft-gantt th.axis, .saft-gantt td.track { min-width: 0; }
            .saft-report-scroll { overflow: visible; }
        }
        .dark .saft-report th { color: var(--gray-50); background: color-mix(in oklab, var(--gray-800) 60%, transparent); }
        .dark .saft-report th, .dark .saft-report td { border-color: var(--gray-700); }
        .dark .saft-report .note, .dark .saft-report .kpi-label { color: var(--gray-400); }
        .dark .saft-report .kpi { color: var(--gray-50); }
        .dark .saft-report .errors { background: color-mix(in oklab, var(--danger-500, #ef4444) 15%, transparent); color: var(--danger-200, #fecaca); border-color: var(--danger-700, #b91c1c); }
    </style>

    @if ($problems !== [])
        <div class="errors" role="alert" data-report-errors>
            <strong>{{ __('reports.ui.cannot_run') }}</strong>
            <ul>
                @foreach ($problems as $problem)
                    <li>{{ $problem }}</li>
                @endforeach
            </ul>
        </div>
    @elseif ($result !== null)
        @if ($result->rows === [])
            <p class="note" data-report-empty>{{ __('reports.ui.no_rows') }}</p>
        @elseif ($visual === 'kpi')
            @php $measure = collect($result->columns)->firstWhere('role', \App\Reports\ReportColumn::MEASURE); @endphp
            <div data-report-kpi>
                <div class="kpi">{{ $formatter->format($result->rows[0][$measure->key] ?? null, $measure) }}</div>
                <div class="kpi-label">{{ $measure->label }}</div>
            </div>
        @elseif (in_array($visual, ['bar', 'line', 'pie'], true) && $chart !== null)
            <div
                class="chart fi-wi-chart"
                x-load
                x-load-src="{{ FilamentAsset::getAlpineComponentSrc('chart', 'filament/widgets') }}"
                wire:ignore
                wire:key="report-chart-{{ md5(json_encode($chart)) }}"
                data-chart-type="{{ $visual }}"
                x-data="chart({
                    cachedData: @js($chart),
                    options: @js(['maintainAspectRatio' => false, 'plugins' => ['legend' => ['display' => count($chart['datasets']) > 1 || $visual === 'pie']]]),
                    type: @js($visual),
                })"
            >
                <canvas x-ref="canvas" aria-label="{{ __('reports.visuals.' . $visual) }}" role="img" style="width: 100%; height: 100%"></canvas>
                <span aria-hidden="true" x-ref="backgroundColorElement" class="fi-wi-chart-bg-color"></span>
                <span aria-hidden="true" x-ref="borderColorElement" class="fi-wi-chart-border-color"></span>
                <span aria-hidden="true" x-ref="gridColorElement" class="fi-wi-chart-grid-color"></span>
                <span aria-hidden="true" x-ref="textColorElement" class="fi-wi-chart-text-color"></span>
                <span aria-hidden="true" x-ref="tooltipBackgroundColorElement" class="fi-wi-chart-tooltip-bg-color"></span>
                <span aria-hidden="true" x-ref="tooltipTextColorElement" class="fi-wi-chart-tooltip-text-color"></span>
                <span aria-hidden="true" x-ref="tooltipBorderColorElement" class="fi-wi-chart-tooltip-border-color"></span>
            </div>
        @elseif ($visual === 'gantt' && ($gantt ?? null) !== null)
            @php
                // Dashboard-Karte: gewählte Spalten (visual.compact), sonst die erste.
                $compactKeys = $result->report->definition->gantt()['compact'] ?? [];
                $ganttColumns = ! $compact ? $result->columns : ($compactKeys === []
                    ? array_slice($result->columns, 0, 1)
                    : array_values(array_filter($result->columns, fn ($column) => in_array($column->key, $compactKeys, true))));
                $hasOverdue = collect($gantt['rows'])->contains('overdue', true);
                $markerRole = $result->report->definition->gantt()['marker'] ?? null;
            @endphp
            <div @class(['saft-gantt', 'compact' => $compact]) data-report-gantt data-gantt-scale="{{ $gantt['scale'] }}" data-gantt-from="{{ $gantt['from'] }}">
                @if (($ganttControls ?? false) && ! $compact)
                    <div class="controls" data-gantt-controls>
                        <span class="label">{{ __('reports.gantt.scale') }}</span>
                        <div style="display: flex; gap: .25rem" role="group" aria-label="{{ __('reports.gantt.scale') }}">
                            @foreach (\App\Reports\ReportDefinition::GANTT_SCALES as $scaleOption)
                                <x-filament::button size="xs" :color="$gantt['scale'] === $scaleOption ? 'primary' : 'gray'" :outlined="$gantt['scale'] !== $scaleOption" wire:click="$set('ganttScale', '{{ $scaleOption }}')" data-gantt-scale-option="{{ $scaleOption }}">
                                    {{ __('reports.gantt.scales.' . $scaleOption) }}
                                </x-filament::button>
                            @endforeach
                        </div>
                        <label class="label" for="gantt-from-{{ $this->getId() }}">{{ __('reports.gantt.from') }}</label>
                        <x-filament::input.wrapper style="width: 11rem">
                            <x-filament::input type="date" id="gantt-from-{{ $this->getId() }}" wire:model.live.debounce.600ms="ganttFrom" data-gantt-from-input />
                        </x-filament::input.wrapper>
                        @if (filled($this->ganttFrom ?? null))
                            <x-filament::link tag="button" size="sm" wire:click="$set('ganttFrom', null)" data-gantt-reset>{{ __('reports.gantt.reset_from') }}</x-filament::link>
                        @endif
                    </div>
                @endif
                <div class="saft-report-scroll">
                    <table role="table" aria-label="{{ __('reports.visuals.gantt') }}">
                        <thead>
                            <tr>
                                @foreach ($ganttColumns as $column)
                                    <th @class(['num' => $column->isNumeric()])>{{ $column->label }}</th>
                                @endforeach
                                <th class="axis" data-gantt-axis>
                                    @foreach ($gantt['ticks'] as $tick)
                                        <div class="tick" style="left: {{ $tick['left'] }}%; width: {{ $tick['width'] }}%"><span>{{ $tick['label'] }}</span></div>
                                    @endforeach
                                    @if ($gantt['today'] !== null)
                                        <div class="today" style="left: {{ $gantt['today'] }}%" data-gantt-today><span>{{ __('reports.gantt.today') }}</span></div>
                                    @endif
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($gantt['rows'] as $ganttRow)
                                @php($url = ($linkRows ?? true) ? $ganttRow['url'] : null)
                                <tr data-gantt-row @if ($ganttRow['overdue']) data-gantt-overdue @endif>
                                    @foreach ($ganttColumns as $column)
                                        <td @class(['num' => $column->isNumeric()])>{{ $formatter->format($ganttRow['row'][$column->key] ?? null, $column) }}</td>
                                    @endforeach
                                    <td class="track">
                                        @foreach ($gantt['weekends'] as $weekend)
                                            <div class="weekend" style="left: {{ $weekend['left'] }}%; width: {{ $weekend['width'] }}%"></div>
                                        @endforeach
                                        @foreach ($gantt['ticks'] as $tick)
                                            <div class="tick" style="left: {{ $tick['left'] }}%"></div>
                                        @endforeach
                                        @if ($gantt['today'] !== null)
                                            <div class="today" style="left: {{ $gantt['today'] }}%"></div>
                                        @endif
                                        @if ($ganttRow['bar'] !== null)
                                            @php($bar = $ganttRow['bar'])
                                            <{{ $url ? 'a' : 'span' }} @if ($url) href="{{ $url }}" @endif
                                                @class(['bar', 'open' => $bar['open'], 'overdue' => $ganttRow['overdue'], 'clip-start' => $bar['clipped_start'], 'clip-end' => $bar['clipped_end']])
                                                style="left: {{ $bar['left'] }}%; width: {{ $bar['width'] }}%; background: {{ $ganttRow['color'] }}"
                                                title="{{ $ganttRow['title'] }}" aria-label="{{ $ganttRow['title'] }}" data-gantt-bar
                                            ></{{ $url ? 'a' : 'span' }}>
                                        @endif
                                        @if ($ganttRow['end_mark'] !== null)
                                            <span class="diamond end" style="left: {{ $ganttRow['end_mark'] }}%; color: {{ $ganttRow['color'] }}" title="{{ $ganttRow['title'] }}" data-gantt-end-mark></span>
                                        @endif
                                        @if ($ganttRow['marker'] !== null)
                                            <span class="diamond" style="left: {{ $ganttRow['marker'] }}%" title="{{ $ganttRow['title'] }}" data-gantt-marker></span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($gantt['legend'] !== [] || $markerRole !== null || $hasOverdue)
                    <div class="legend" data-gantt-legend>
                        @if ($gantt['legend'] !== [])
                            <strong style="font-weight: 600">{{ $result->fieldColumn($result->report->definition->gantt()['color'] ?? '')?->label }}:</strong>
                        @endif
                        @foreach ($gantt['legend'] as $entry)
                            <span><i style="background: {{ $entry['color'] }}"></i>{{ $entry['label'] }}</span>
                        @endforeach
                        @if ($markerRole !== null)
                            <span><i class="diamond-sample"></i>{{ $result->fieldColumn($markerRole)?->label }}</span>
                        @endif
                        @if ($hasOverdue)
                            <span><i class="overdue-sample"></i>{{ __('reports.gantt.overdue') }}</span>
                        @endif
                    </div>
                @endif
                @if ($gantt['undated'] !== [])
                    <div class="undated" data-gantt-undated>
                        @if ($compact)
                            <p class="note">{{ trans_choice('reports.gantt.undated_count', count($gantt['undated']), ['count' => count($gantt['undated'])]) }}</p>
                        @else
                            <h4>{{ __('reports.gantt.undated') }}</h4>
                            <ul>
                                @foreach ($gantt['undated'] as $item)
                                    @php($url = ($linkRows ?? true) ? $item['url'] : null)
                                    <li data-gantt-undated-item>
                                        @if ($url)<a href="{{ $url }}" class="record-link">{{ $item['label'] ?: '#' }}</a>@else{{ $item['label'] }}@endif
                                        @if ($item['check']) <span class="check">– {{ __('reports.gantt.check_dates') }}</span>@endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif
            </div>
        @elseif (($cross = $result->crossTab()) !== null && $visual !== 'table')
            <div class="saft-report-scroll">
                <table data-report-crosstab>
                    <thead>
                        <tr>
                            @foreach ($cross->rowColumns as $column)
                                <th>{{ $column->label }}</th>
                            @endforeach
                            @foreach ($cross->columnValues as $value)
                                @foreach ($cross->measures as $measure)
                                    <th class="num">
                                        {{ $formatter->format($value, $cross->column) ?: __('reports.ui.empty_value') }}@if (count($cross->measures) > 1) · {{ $measure->label }}@endif
                                    </th>
                                @endforeach
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cross->rows as $row)
                            <tr>
                                @foreach ($cross->rowColumns as $i => $column)
                                    <td>{{ $column->link($row['keys'][$i]) ?? $formatter->format($row['keys'][$i], $column) }}</td>
                                @endforeach
                                @foreach ($cross->columnValues as $value)
                                    @foreach ($cross->measures as $measure)
                                        <td class="num">{{ $formatter->format($cross->cell($row, $value, $measure->key), $measure) }}</td>
                                    @endforeach
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($cross->truncatedColumns)
                <p class="note">{{ __('reports.ui.columns_truncated', ['max' => config('reports.max_crosstab_columns')]) }}</p>
            @endif
        @else
            {{-- Der Link zum Datensatz steht in der ersten Spalte ohne Adresse (B-254); gibt es keine, als Symbol vor der ersten. --}}
            @php($recordColumn = collect($result->columns)->search(fn ($column): bool => ! $column->isUrl()))
            <div class="saft-report-scroll">
                <table data-report-table>
                    <thead>
                        <tr>
                            @foreach ($result->columns as $column)
                                @php($sortLevel = isset($sortTokens[$column->key]) ? array_search($sortTokens[$column->key], array_column($sortLevels ?? [], 'token'), true) : false)
                                <th @class(['num' => $column->isNumeric()]) @if (isset($sortTokens[$column->key])) aria-sort="{{ $sortLevel === false ? 'none' : ($sortLevels[$sortLevel]['dir'] === 'asc' ? 'ascending' : 'descending') }}" @endif>
                                    @if (isset($sortTokens[$column->key]))
                                        {{-- Im Editor: Klick sortiert (aufsteigend, absteigend, keine), Umschalt+Klick fügt eine Stufe hinzu (B-185). --}}
                                        <button type="button" wire:click="sortBy('{{ $sortTokens[$column->key] }}', $event.shiftKey)" title="{{ __('reports.ui.sort_header_hint') }}" style="font: inherit; color: inherit; background: none; border: 0; padding: 0; cursor: pointer">
                                            {{ $column->label }}
                                            @if ($sortLevel !== false) <span data-sort-level="{{ $sortLevel + 1 }}">{{ $sortLevels[$sortLevel]['dir'] === 'asc' ? '▲' : '▼' }}@if (count($sortLevels) > 1)<sub>{{ $sortLevel + 1 }}</sub>@endif</span> @endif
                                        </button>
                                    @else
                                        {{ $column->label }}
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($result->rows as $rowIndex => $row)
                            {{-- Zeile einer Liste: Klick öffnet den Datensatz der Grundtabelle (B-244). --}}
                            @php($url = $links[$rowIndex] ?? null)
                            <tr @if ($url) data-record-link x-data x-on:click="if (! $event.target.closest('a, button')) window.location.href = @js($url)" @endif>
                                @foreach ($result->columns as $columnIndex => $column)
                                    <td @class(['num' => $column->isNumeric()])>
                                        @if ($url && $columnIndex === $recordColumn)
                                            <a href="{{ $url }}" class="record-link">{{ $formatter->format($row[$column->key], $column) ?: '…' }}</a>
                                        @else
                                            @if ($url && $recordColumn === false && $columnIndex === 0)
                                                <a href="{{ $url }}" class="record-link" title="{{ __('tables.url.open_record') }}" aria-label="{{ __('tables.url.open_record') }}">{{ svg('heroicon-m-document-text', 'saft-url-record') }}</a>
                                            @endif
                                            {{ $column->link($row[$column->key]) ?? $formatter->format($row[$column->key], $column) }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($result->truncated)
            <p class="note" data-report-truncated>{{ $truncatedText ?? __('reports.ui.truncated', ['count' => number_format(count($result->rows), 0, ',', '\'')]) }}</p>
        @endif

        @foreach ($result->report->snapshots as $snapshotTableId => $snapshot)
            <p class="note" data-report-snapshot="{{ $snapshotTableId }}">{{ __('snapshots.as_of', [
                'table' => $result->report->tables[$snapshotTableId]->label,
                'connection' => $result->report->tables[$snapshotTableId]->databaseConnection?->name,
                'time' => $snapshot->finished_at?->timezone(config('app.timezone'))->format('d.m.Y H:i'),
            ]) }}</p>
        @endforeach
    @endif
</div>
