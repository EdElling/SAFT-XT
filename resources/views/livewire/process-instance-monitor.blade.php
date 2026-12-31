{{-- Zustand einer Instanz (App\Livewire\ProcessInstanceMonitor): fragt nach, solange sie läuft. --}}
<div @if ($instance->status === \App\Models\ProcessInstance::RUNNING || $waitWork !== null) wire:poll.2s @endif
    data-process-monitor data-status="{{ $instance->status }}" style="display: flex; flex-direction: column; gap: 1.5rem;">
    <x-filament::section>
        <x-slot name="heading">
            <x-filament::badge :color="$color" style="display: inline-flex;" data-process-status>{{ __('processes.status.'.$statusKey) }}</x-filament::badge>
        </x-slot>

        @if ($canCancel && $instance->isOpen())
            <x-slot name="afterHeader">
                <div style="display: flex; gap: .5rem;">
                    @if ($canPause)
                        <x-filament::button color="warning" size="sm" icon="heroicon-o-pause" wire:click="pause" data-process-pause>
                            {{ __('processes.ui.actions.pause') }}
                        </x-filament::button>
                    @endif
                    @if ($canResume)
                        <x-filament::button color="primary" size="sm" icon="heroicon-o-play" wire:click="resume" data-process-resume>
                            {{ __('processes.ui.actions.resume') }}
                        </x-filament::button>
                    @endif
                    @if ($canWake)
                        {{ $this->wakeAction }}
                    @endif
                    @if ($canExtend)
                        {{ $this->extendAction }}
                    @endif
                    {{ $this->cancelAction }}
                </div>
            </x-slot>
        @elseif ($canRetry)
            <x-slot name="afterHeader">
                <div style="display: flex; gap: .5rem;">
                    {{ $this->retryAction }}
                </div>
            </x-slot>
        @endif

        <div style="font-size: .875rem; display: flex; flex-direction: column; gap: .5rem;">
            @if ($wakeAt !== null)
                <p data-process-wake-at>{{ __('processes.flow.waiting_until', ['date' => $wakeAt]) }}</p>
            @elseif ($waitRecord !== null)
                <p data-process-wait-record>{{ $waitRecord }}</p>
            @elseif ($waitTask !== null)
                <p data-process-wait-task>
                    {{ $waitTask['text'] }}
                    @if ($waitTask['url'] !== null)
                        <x-filament::link :href="$waitTask['url']" size="sm" data-process-task-link>{{ __('processes.flow.open_task') }}</x-filament::link>
                    @endif
                </p>
            @elseif ($waitWork !== null)
                <p data-process-wait-work>
                    {{ $waitWork['text'] }}
                    @if ($waitWork['url'] !== null)
                        <x-filament::link :href="$waitWork['url']" size="sm" data-process-work-link>{{ __('processes.flow.open_work') }}</x-filament::link>
                    @endif
                </p>
            @elseif ($waitCall !== null)
                <p data-process-wait-call>
                    {{ $waitCall['text'] }}
                    @if ($waitCall['url'] !== null)
                        <x-filament::link :href="$waitCall['url']" size="sm" data-process-call-link>{{ __('processes.flow.open_call') }}</x-filament::link>
                    @endif
                </p>
            @elseif (filled($instance->message))
                <p data-process-message>{{ $instance->message }}</p>
            @endif

            @if ($canRetry)
                <p style="color: var(--gray-500);" data-process-retry-hint>{{ __('processes.flow.retry_hint') }}</p>
            @elseif ($retryAtCaller !== null)
                <p style="color: var(--gray-500);" data-process-retry-at-caller>
                    {{ __('processes.flow.retry_at_caller') }}
                    <x-filament::link :href="$retryAtCaller" size="sm">{{ __('processes.flow.open_caller') }}</x-filament::link>
                </p>
            @endif

            @if ($expires !== null)
                <p style="color: var(--gray-500);" data-process-expires>
                    {{ __(match ($instance->status) {
                        \App\Models\ProcessInstance::PAUSED => 'processes.ui.expires_paused',
                        \App\Models\ProcessInstance::PROPOSED => 'processes.ui.expires_proposal',
                        default => 'processes.ui.expires_preview',
                    }, ['date' => $expires]) }}
                </p>
            @endif

            @if ($heldAdHoc !== null)
                <p style="color: var(--danger-600);" data-process-held data-process-held-adhoc>{{ __('processes.ui.held_hint_adhoc', ['reason' => $heldAdHoc]) }}</p>
            @elseif ($held)
                <p style="color: var(--danger-600);" data-process-held>{{ __('processes.ui.held_hint') }}</p>
            @endif

            @if ($runUntilText !== null)
                <p style="color: var(--gray-500);" data-process-run-until>{{ __('processes.ui.run_until', ['date' => $runUntilText]) }}</p>
            @endif

            @if ($limitPaused)
                <p style="color: var(--warning-600);" data-process-limit>{{ __('processes.ui.limit_paused') }}</p>
            @endif

            @if ($isProcess && (isset($counters['processed']) || isset($counters['failed'])))
            <p style="color: var(--gray-500);" data-process-counters>
                {{ __('processes.flow.counters', ['processed' => $counters['processed'] ?? 0, 'failed' => $counters['failed'] ?? 0]) }}
            </p>
            @endif

            @if (! $isProcess)
            <p style="color: var(--gray-500);" data-process-counters>
                {{ __('processes.ui.counters', [
                    'hits' => $counters['hits'] ?? 0,
                    'processed' => $counters['processed'] ?? 0,
                    'failed' => $counters['failed'] ?? 0,
                    'skipped' => $counters['skipped'] ?? 0,
                ]) }}
            </p>
            @endif

            @foreach ($files as $file)
                <div data-process-file>
                    <x-filament::link :href="$file['url']" icon="heroicon-o-arrow-down-tray">
                        {{ trans_choice($file['report'] ? 'processes.ui.report_download' : 'processes.ui.file_download', $file['count'], ['name' => $file['name'], 'count' => $file['count']]) }}
                    </x-filament::link>
                </div>
            @endforeach

            @if ($dataUrl !== null)
                <div>
                    <x-filament::link :href="$dataUrl" icon="heroicon-o-table-cells" data-process-data-link>{{ __('processes.ui.actions.open_hits') }}</x-filament::link>
                </div>
            @endif
        </div>
    </x-filament::section>

    {{-- Vorschlag des Assistenten (B-051 P6a.1a) oder einmalige Ausführung aus dem Editor (B-275): was er tut und wie der Probelauf ausging. --}}
    @if ($proposal !== null)
        <x-filament::section data-process-proposal>
            <x-slot name="heading">{{ __($instance->fromAssistant() ? 'processes.ui.proposal.title' : 'processes.ui.proposal.title_once') }}</x-slot>
            <x-slot name="description">{{ __($isProcess ? 'processes.ui.proposal.description_process' : 'processes.ui.proposal.description') }}</x-slot>

            @include('filament.processes.summary', ['lines' => $proposal['lines']])

            <div style="margin-top: 1rem; font-size: .875rem; display: flex; flex-direction: column; gap: .35rem;" data-proposal-trial>
                <p style="font-weight: 600;">{{ __('processes.ui.proposal.trial_title') }}</p>
                @if ($isProcess)
                    <p>{{ trans_choice('processes.ui.proposal.trial_process', (int) ($proposal['trial']['records'] ?? 0), ['count' => (int) ($proposal['trial']['records'] ?? 0)]) }}</p>
                @else
                    <p>{{ trans_choice('processes.ui.proposal.trial', (int) ($proposal['trial']['tried'] ?? 0), [
                        'tried' => (int) ($proposal['trial']['tried'] ?? 0),
                        'ok' => (int) ($proposal['trial']['ok'] ?? 0),
                        'failed' => (int) ($proposal['trial']['failed'] ?? 0),
                        'records' => (int) ($proposal['trial']['records'] ?? 0),
                    ]) }}</p>
                @endif
                @if ($proposal['trial']['waiting'] ?? false)
                    <p style="color: var(--gray-500);" data-proposal-trial-waiting>{{ __('processes.ui.proposal.trial_waiting') }}</p>
                @elseif ($proposal['trial']['stopped'] ?? false)
                    <p style="color: var(--warning-600);" data-proposal-trial-stopped>{{ __('processes.ui.proposal.trial_stopped') }}</p>
                @endif
                @if ($proposal['sends'])
                    <p data-proposal-trial-mails>{{ trans_choice('processes.ui.proposal.trial_mails', $proposal['mails'], ['count' => $proposal['mails']]) }}</p>
                @endif
                @if ($proposal['files'] !== [])
                    <div data-proposal-trial-files>
                        <p>{{ __('processes.ui.proposal.trial_files') }}</p>
                        <ul style="list-style: disc; padding-left: 1.25rem;">
                            @foreach ($proposal['files'] as $file)
                                <li data-proposal-trial-file="{{ $file['block'] }}">{{ $file['text'] }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @foreach ($proposal['errors'] as $error)
                    <p style="color: var(--danger-600);" data-proposal-trial-error="{{ $error['code'] }}">{{ trans_choice('processes.ui.proposal.trial_error', $error['count'], ['message' => $error['text'], 'count' => $error['count']]) }}</p>
                @endforeach
                @foreach ($proposal['warnings'] as $warning)
                    <p style="color: var(--warning-600);" data-proposal-warning>{{ __('processes.ui.check.warning') }}: {{ $warning['message'] ?? '' }}</p>
                @endforeach
            </div>
        </x-filament::section>
    @endif

    {{-- Fortschritt des laufenden bzw. letzten Stücks; der Schlüssel wechselt mit jedem Stück. Wartet die Instanz auf eine
         Arbeit (B-142 P4.3), deren Fortschritt: Sieht die startende Person zu, treibt ihr Browser sie voran. --}}
    @if ($waitWork !== null && $waitWorkId !== null)
        <livewire:work-progress :work-id="$waitWorkId" :key="'process-wait-work-'.$waitWorkId" />
    @elseif ($workId !== null && $instance->status === \App\Models\ProcessInstance::RUNNING)
        <livewire:work-progress :work-id="$workId" :key="'process-work-'.$workId" />
    @endif

    @if ($preview !== null)
        <x-filament::section data-process-preview>
            <x-slot name="heading">{{ __($proposal !== null ? 'processes.ui.proposal.hits_title' : 'processes.ui.preview.title') }}</x-slot>
            <x-slot name="description">
                {{ __('processes.ui.preview.description', ['visible' => $preview['visible'], 'selected' => $preview['visible'] - count($deselected)]) }}
            </x-slot>

            @if ($preview['hidden'] > 0)
                <p style="font-size: .875rem; color: var(--warning-600); margin-bottom: .75rem;" data-preview-hidden>
                    {{ trans_choice('processes.ui.preview.hidden', $preview['hidden'], ['count' => $preview['hidden']]) }}
                </p>
            @endif

            @if ($preview['rows'] === [])
                <p style="font-size: .875rem; color: var(--gray-500);">{{ __('processes.ui.preview.empty') }}</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; font-size: .875rem; border-collapse: collapse;">
                        <thead>
                            <tr style="text-align: left; border-bottom: 1px solid var(--gray-200);">
                                <th style="padding: .375rem .5rem; width: 6rem;">{{ __('processes.ui.preview.process') }}</th>
                                @foreach ($preview['fields'] as $field)
                                    <th style="padding: .375rem .5rem;">{{ $field->label }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($preview['rows'] as $row)
                                <tr wire:key="hit-{{ $row['id'] }}" style="border-bottom: 1px solid var(--gray-100);" data-preview-row="{{ $row['id'] }}">
                                    <td style="padding: .375rem .5rem;">
                                        <input type="checkbox" class="fi-checkbox-input" @checked(! in_array($row['id'], $deselected, true))
                                            @disabled(! $canControl) wire:click="toggle('{{ $row['id'] }}')" data-preview-toggle="{{ $row['id'] }}">
                                    </td>
                                    @foreach ($row['values'] as $value)
                                        <td style="padding: .375rem .5rem;">{{ $value ?? '–' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($preview['pages'] > 1)
                    <div style="display: flex; gap: .5rem; align-items: center; margin-top: .75rem; font-size: .875rem;">
                        <x-filament::button size="xs" color="gray" wire:click="goTo({{ $page - 1 }})" :disabled="$page <= 1">‹</x-filament::button>
                        <span>{{ __('processes.ui.preview.page', ['page' => $page, 'pages' => $preview['pages']]) }}</span>
                        <x-filament::button size="xs" color="gray" wire:click="goTo({{ $page + 1 }})" :disabled="$page >= $preview['pages']">›</x-filament::button>
                    </div>
                @endif
            @endif

            @if ($canControl && $proposal === null && ! $held)
                <div style="margin-top: 1rem; display: flex; gap: .5rem;">
                    <x-filament::button icon="heroicon-o-check" wire:click="confirm" data-preview-confirm>
                        {{ __('processes.ui.actions.confirm', ['count' => $preview['visible'] - count($deselected) + $preview['hidden']]) }}
                    </x-filament::button>
                </div>
            @endif
        </x-filament::section>
    @endif

    {{-- Freigabe eines Vorschlags: Grenze und je heiklem Schritt ein Häkchen; nur die Person, die ihn bekommen hat. --}}
    @if ($proposal !== null && $canControl)
        <x-filament::section data-process-approval>
            <x-slot name="heading">{{ __('processes.ui.proposal.approval_title') }}</x-slot>
            <x-slot name="description">{{ __($isProcess ? 'processes.ui.proposal.approval_description_process' : 'processes.ui.proposal.approval_description') }}</x-slot>

            <div style="display: flex; flex-direction: column; gap: 1rem; font-size: .875rem;">
                @if ($isProcess)
                    <div style="max-width: 16rem;">
                        <label for="proposal-run-until" style="display: block; font-weight: 500; margin-bottom: .25rem;">{{ __('processes.ui.proposal.run_until') }}</label>
                        <x-filament::input.wrapper :valid="! $errors->has('runUntil')">
                            <x-filament::input type="date" id="proposal-run-until" wire:model="runUntil" :min="now()->addDay()->toDateString()" :max="\App\Processes\AdHocActor::defaultRunUntil()->toDateString()" data-proposal-run-until />
                        </x-filament::input.wrapper>
                        @error('runUntil')
                            <p style="color: var(--danger-600); margin-top: .25rem;" data-proposal-run-until-error>{{ $message }}</p>
                        @enderror
                        <p style="color: var(--gray-500); margin-top: .25rem;">{{ __('processes.ui.proposal.run_until_help', ['days' => \App\Processes\AdHocActor::MAX_DAYS]) }}</p>
                    </div>
                @endif

                <div style="max-width: 16rem;">
                    <label for="proposal-max-records" style="display: block; font-weight: 500; margin-bottom: .25rem;">{{ __('processes.ui.proposal.max_records') }}</label>
                    <x-filament::input.wrapper :valid="! $errors->has('maxRecords')">
                        <x-filament::input type="number" min="1" id="proposal-max-records" wire:model="maxRecords" data-proposal-max-records />
                    </x-filament::input.wrapper>
                    @error('maxRecords')
                        <p style="color: var(--danger-600); margin-top: .25rem;" data-proposal-max-records-error>{{ $message }}</p>
                    @enderror
                    <p style="color: var(--gray-500); margin-top: .25rem;">{{ __('processes.ui.proposal.max_records_help') }}</p>
                </div>

                @if ($proposal['sends'])
                    <div style="max-width: 16rem;">
                        <label for="proposal-max-mails" style="display: block; font-weight: 500; margin-bottom: .25rem;">{{ __('processes.ui.proposal.max_mails') }}</label>
                        <x-filament::input.wrapper :valid="! $errors->has('maxMails')">
                            <x-filament::input type="number" min="0" id="proposal-max-mails" wire:model="maxMails" data-proposal-max-mails />
                        </x-filament::input.wrapper>
                        @error('maxMails')
                            <p style="color: var(--danger-600); margin-top: .25rem;" data-proposal-max-mails-error>{{ $message }}</p>
                        @enderror
                        <p style="color: var(--gray-500); margin-top: .25rem;">{{ trans_choice('processes.ui.proposal.max_mails_help', $proposal['mails'], ['count' => $proposal['mails']]) }}</p>
                    </div>
                @endif

                @if ($proposal['risky'] !== [])
                    <div style="display: flex; flex-direction: column; gap: .5rem;" data-proposal-risky>
                        <p style="font-weight: 500; color: var(--danger-600);">{{ __('processes.ui.proposal.risky_title') }}</p>
                        @foreach ($proposal['risky'] as $step)
                            <label style="display: flex; gap: .5rem; align-items: center;">
                                <input type="checkbox" class="fi-checkbox-input" value="{{ $step['id'] }}" wire:model="confirmedRisky" data-proposal-risky-step="{{ $step['id'] }}">
                                <span>{{ $step['text'] }}</span>
                            </label>
                        @endforeach
                    </div>
                @endif

                <div style="display: flex; gap: .5rem;">
                    <x-filament::button icon="heroicon-o-play" wire:click="approve" data-proposal-approve>
                        {{ __('processes.ui.proposal.approve') }}
                    </x-filament::button>
                    {{ $this->rejectAction }}
                </div>
            </div>
        </x-filament::section>
    @endif
    <x-filament-actions::modals />
</div>
