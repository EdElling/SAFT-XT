{{-- Bestätigung einer Wiederherstellung (B-141 W2): Sperre für alle, wer in den letzten Minuten geschrieben hat. --}}
@php /** @var list<array{who: string, table: string, count: int, last: string}> $recent */ @endphp
<div class="saft-restore-confirm" data-app-restore-confirm>
    <style>
        .saft-restore-confirm { display: grid; gap: .75rem; font-size: .875rem; text-align: left; }
        .saft-restore-confirm .title { font-weight: 600; }
        .saft-restore-confirm .muted { color: var(--gray-500); }
        .saft-restore-confirm ul { list-style: disc; padding-left: 1.25rem; display: grid; gap: .25rem; }
        .saft-restore-confirm .warning { border-radius: .5rem; padding: .75rem; background: color-mix(in oklab, var(--warning-500) 12%, transparent); color: var(--warning-700); }
        .dark .saft-restore-confirm .warning { color: var(--warning-400); }
    </style>
    <div class="warning">
        <p class="title">{{ __('apps.restore.lock_title') }}</p>
        <p>{{ __('apps.restore.lock_help') }}</p>
    </div>
    <div data-app-restore-recent>
        <p class="title">{{ __('apps.restore.recent_title', ['minutes' => \App\Apps\Backup\AppActivity::RECENT_MINUTES]) }}</p>
        @if ($recent === [])
            <p class="muted">{{ __('apps.restore.recent_none') }}</p>
        @else
            <ul>
                @foreach ($recent as $writer)
                    <li>{{ trans_choice('apps.restore.recent', $writer['count'], $writer) }}</li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
