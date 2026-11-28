{{-- Vorschau bzw. Bericht einer Wiederherstellung (B-141 W2): je Tabelle, Hindernisse, Hinweise, geleerte Verweise, Änderungen. --}}
@php
    /** @var array<string, mixed> $result */
    /** @var bool $report  Bericht nach der Wiederherstellung statt Vorschau */
    $report ??= false;
    $number = static fn (mixed $n): string => number_format((int) $n, 0, '.', '\'');
@endphp
<div class="saft-restore" data-app-restore-{{ $report ? 'report' : 'preview' }}>
    <style>
        .saft-restore { display: grid; gap: .75rem; font-size: .875rem; text-align: left; }
        .saft-restore .muted { color: var(--gray-500); }
        .saft-restore .title { font-weight: 600; }
        .saft-restore ul { list-style: disc; padding-left: 1.25rem; display: grid; gap: .25rem; }
        .saft-restore table { width: 100%; border-collapse: collapse; }
        .saft-restore th, .saft-restore td { text-align: left; padding: .375rem .5rem; border-bottom: 1px solid var(--gray-200); vertical-align: top; }
        .dark .saft-restore th, .dark .saft-restore td { border-color: var(--gray-700); }
        .saft-restore th { font-weight: 500; color: var(--gray-500); }
        .saft-restore .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .saft-restore .box { border-radius: .5rem; padding: .75rem; }
        .saft-restore .danger { background: color-mix(in oklab, var(--danger-500) 10%, transparent); color: var(--danger-700); }
        .dark .saft-restore .danger { color: var(--danger-400); }
    </style>

    @if (! $report && ($result['obstacles'] ?? []) !== [])
        <div class="box danger" data-app-restore-obstacles>
            <p class="title">{{ __('apps.restore.obstacles_title') }}</p>
            <ul>
                @foreach ($result['obstacles'] as $obstacle)
                    <li>{{ $obstacle }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @unless ($report)
        <p>{{ __('apps.restore.preview_intro', ['backup' => $result['backup'] ?? '', 'time' => filled($result['backup_at'] ?? null) ? \Illuminate\Support\Carbon::parse($result['backup_at'])->timezone(config('app.timezone'))->format('d.m.Y H:i') : '–']) }}</p>
    @endunless

    <table data-app-restore-tables>
        <thead>
            <tr>
                <th>{{ __('apps.restore.columns.table') }}</th>
                @unless ($report)
                    <th class="num">{{ __('apps.restore.columns.today') }}</th>
                    <th class="num">{{ __('apps.restore.columns.backup') }}</th>
                @endunless
                <th class="num">{{ __($report ? 'apps.restore.columns.updated' : 'apps.restore.columns.update') }}</th>
                <th class="num">{{ __($report ? 'apps.restore.columns.inserted' : 'apps.restore.columns.insert') }}</th>
                <th class="num">{{ __($report ? 'apps.restore.columns.deleted' : 'apps.restore.columns.delete') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($result['tables'] ?? [] as $row)
                <tr>
                    <td>{{ $row['table'] }}@if ($row['removed'] ?? false) <span class="muted">({{ __('apps.restore.removed') }})</span>@endif</td>
                    @unless ($report)
                        <td class="num">{{ $number($row['today']) }}</td>
                        <td class="num">{{ $number($row['backup']) }}</td>
                    @endunless
                    <td class="num">{{ $number($row['update']) }}</td>
                    <td class="num">{{ $number($row['insert']) }}</td>
                    <td class="num">{{ $number($row['delete']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @unless ($report)
        <p class="muted">{{ __('apps.restore.columns_help') }}</p>
    @endunless

    @if (($result['emptied'] ?? []) !== [])
        <div data-app-restore-emptied>
            <p class="title">{{ __($report ? 'apps.restore.emptied_report' : 'apps.restore.emptied_title') }}</p>
            <ul>
                @foreach ($result['emptied'] as $emptied)
                    <li>{{ trans_choice('apps.restore.emptied', (int) $emptied['count'], $emptied) }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (($result['notices'] ?? []) !== [])
        <div data-app-restore-notices>
            <p class="title">{{ __('apps.restore.notices_title') }}</p>
            <ul>
                @foreach ($result['notices'] as $notice)
                    <li>{{ $notice }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @unless ($report)
        <div data-app-restore-changes>
            <p class="title">{{ __('apps.restore.changes_title') }}</p>
            @if (($result['changes'] ?? []) === [])
                <p class="muted">{{ __('apps.restore.changes_none') }}</p>
            @else
                <ul>
                    @foreach ($result['changes'] as $change)
                        <li>{{ trans_choice('apps.restore.change', (int) $change['count'], ['who' => $change['who'], 'table' => $change['table'], 'count' => $number($change['count']), 'last' => $change['last']]) }}</li>
                    @endforeach
                </ul>
                <p class="muted">{{ __('apps.restore.changes_help') }}</p>
            @endif
        </div>
    @endunless

    @if ($report && filled($result['before'] ?? null))
        <p>{{ __('apps.restore.report_before', ['backup' => $result['before']]) }}</p>
    @endif
</div>
