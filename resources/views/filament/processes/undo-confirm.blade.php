{{-- Bestätigung „Zurücknehmen“ einer Instanz (B-142 P1b.1, App\Filament\Resources\ProcessInstances\Actions\UndoProcessAction). --}}
<div class="saft-process-undo" data-process-undo-confirm>
    <style>
        .saft-process-undo { display: grid; gap: .5rem; font-size: .875rem; text-align: left; }
        .saft-process-undo .muted { color: var(--gray-500); }
        .saft-process-undo .warn { color: var(--warning-700); }
        .dark .saft-process-undo .warn { color: var(--warning-400); }
        .saft-process-undo ul { list-style: disc; padding-left: 1.25rem; display: grid; gap: .25rem; color: var(--gray-600); }
        .dark .saft-process-undo ul { color: var(--gray-400); }
    </style>
    @php($counts = $preview['counts'])
    @if ($preview['partial'])
        <p class="muted" data-process-undo-partial>{{ __('processes.undo.partial', ['scan' => $scan, 'count' => $preview['total']]) }}</p>
    @endif
    <p data-process-undo-counts>
        <strong>{{ trans_choice('data.bulk.undo.preview_revert', $counts['revert'], ['count' => $counts['revert']]) }}</strong>
        @foreach (['already' => 'preview_already', 'changed' => 'preview_changed', 'not_logged' => 'preview_not_logged', 'gone' => 'preview_gone'] as $key => $text)
            @if ($counts[$key] > 0)
                <span class="{{ $key === 'already' ? 'muted' : 'warn' }}">{{ trans_choice('data.bulk.undo.'.$text, $counts[$key], ['count' => $counts[$key]]) }}</span>
            @endif
        @endforeach
    </p>
    @if (count($preview['tables']) > 0)
        <p class="muted">{{ __('processes.undo.tables') }}</p>
        <ul data-process-undo-tables>
            @foreach ($preview['tables'] as $name => $table)
                <li data-process-undo-table="{{ $name }}">{{ $table['label'] }}: {{ $table['count'] }}</li>
            @endforeach
        </ul>
    @endif
    @if (($preview['subprocesses'] ?? 0) > 0)
        <p data-process-undo-subprocesses>{{ trans_choice('processes.undo.subprocesses', $preview['subprocesses'], ['count' => $preview['subprocesses']]) }}</p>
    @endif
    <p>{{ __('processes.undo.explain') }}</p>
    <ul data-process-undo-hints>
        @foreach ($preview['lost'] ?? [] as $note)
            <li class="warn" data-process-undo-lost>{{ $note }}</li>
        @endforeach
        @if ($preview['notifications'] > 0)
            <li data-process-undo-notifications>{{ trans_choice('processes.undo.notifications_remain', $preview['notifications'], ['count' => $preview['notifications']]) }}</li>
        @endif
        @if (($preview['mails'] ?? 0) > 0)
            <li data-process-undo-mails>{{ trans_choice('processes.undo.mails_remain', $preview['mails'], ['count' => $preview['mails']]) }}</li>
        @endif
        @if (($preview['files'] ?? 0) > 0)
            <li data-process-undo-files>{{ trans_choice('processes.undo.files_back', $preview['files'], ['count' => $preview['files']]) }}</li>
        @endif
        @if (($preview['documents'] ?? 0) > 0)
            <li data-process-undo-documents>{{ trans_choice('processes.undo.documents_remain', $preview['documents'], ['count' => $preview['documents']]) }}</li>
        @endif
        @if (($preview['tasks'] ?? 0) > 0)
            <li data-process-undo-tasks>{{ trans_choice('processes.undo.tasks_remain', $preview['tasks'], ['count' => $preview['tasks']]) }}</li>
        @endif
        @if (($preview['started'] ?? 0) > 0)
            <li data-process-undo-started>{{ trans_choice('processes.undo.started_remain', $preview['started'], ['count' => $preview['started']]) }}</li>
        @endif
        @if (($preview['works'] ?? 0) > 0)
            <li data-process-undo-works>{{ trans_choice('processes.undo.works_remain', $preview['works'], ['count' => $preview['works']]) }}</li>
        @endif
        @if (($preview['structure']['remove'] ?? 0) > 0)
            <li data-process-undo-structure-remove>{{ trans_choice('processes.undo.structure_remove', $preview['structure']['remove'], ['count' => $preview['structure']['remove']]) }}</li>
        @endif
        @if (($preview['structure']['changed'] ?? 0) > 0)
            <li data-process-undo-structure-changed>{{ trans_choice('processes.undo.structure_changed', $preview['structure']['changed'], ['count' => $preview['structure']['changed']]) }}</li>
        @endif
        @if (($preview['structure']['remain'] ?? 0) > 0)
            <li data-process-undo-structure-remain>{{ trans_choice('processes.undo.structure_remain', $preview['structure']['remain'], ['count' => $preview['structure']['remain']]) }}</li>
        @endif
        <li>{{ __('processes.undo.numbers') }}</li>
        @if ($again)
            <li>{{ __(($process ?? false) ? 'processes.undo.again_process' : 'processes.undo.again') }}</li>
        @endif
    </ul>
</div>
