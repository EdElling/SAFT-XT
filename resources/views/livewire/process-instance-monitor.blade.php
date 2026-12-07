{{-- Zustand einer Instanz (App\Livewire\ProcessInstanceMonitor): fragt nach, solange sie läuft. --}}
<div @if ($instance->status === \App\Models\ProcessInstance::RUNNING) wire:poll.2s @endif
    data-process-monitor data-status="{{ $instance->status }}" style="display: flex; flex-direction: column; gap: 1.5rem;">
    <x-filament::section>
        <x-slot name="heading">
            <x-filament::badge :color="$color" style="display: inline-flex;" data-process-status>{{ __('processes.status.'.$instance->status) }}</x-filament::badge>
        </x-slot>

        @if ($canCancel && $instance->isOpen())
            <x-slot name="afterHeader">
                <div style="display: flex; gap: .5rem;">
                    @if ($canResume)
                        <x-filament::button color="primary" size="sm" icon="heroicon-o-play" wire:click="resume" data-process-resume>
                            {{ __('processes.ui.actions.resume') }}
                        </x-filament::button>
                    @endif
                    <x-filament::button color="danger" size="sm" icon="heroicon-o-x-circle" wire:click="cancel"
                        wire:confirm="{{ __('processes.ui.actions.cancel_confirm') }}" data-process-cancel>
                        {{ __('processes.ui.actions.cancel') }}
                    </x-filament::button>
                </div>
            </x-slot>
        @endif

        <div style="font-size: .875rem; display: flex; flex-direction: column; gap: .5rem;">
            @if (filled($instance->message))
                <p data-process-message>{{ $instance->message }}</p>
            @endif

            @if ($expires !== null)
                <p style="color: var(--gray-500);" data-process-expires>
                    {{ __($instance->status === \App\Models\ProcessInstance::PAUSED ? 'processes.ui.expires_paused' : 'processes.ui.expires_preview', ['date' => $expires]) }}
                </p>
            @endif

            @if ($limitPaused)
                <p style="color: var(--warning-600);" data-process-limit>{{ __('processes.ui.limit_paused') }}</p>
            @endif

            <p style="color: var(--gray-500);" data-process-counters>
                {{ __('processes.ui.counters', [
                    'hits' => $counters['hits'] ?? 0,
                    'processed' => $counters['processed'] ?? 0,
                    'failed' => $counters['failed'] ?? 0,
                    'skipped' => $counters['skipped'] ?? 0,
                ]) }}
            </p>

            @foreach ($files as $file)
                <div data-process-file>
                    <x-filament::link :href="$file['url']" icon="heroicon-o-arrow-down-tray">
                        {{ trans_choice('processes.ui.file_download', $file['count'], ['name' => $file['name'], 'count' => $file['count']]) }}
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

    {{-- Fortschritt des laufenden bzw. letzten Stücks; der Schlüssel wechselt mit jedem Stück. --}}
    @if ($workId !== null && $instance->status === \App\Models\ProcessInstance::RUNNING)
        <livewire:work-progress :work-id="$workId" :key="'process-work-'.$workId" />
    @endif

    @if ($preview !== null)
        <x-filament::section data-process-preview>
            <x-slot name="heading">{{ __('processes.ui.preview.title') }}</x-slot>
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

            @if ($canControl)
                <div style="margin-top: 1rem; display: flex; gap: .5rem;">
                    <x-filament::button icon="heroicon-o-check" wire:click="confirm" data-preview-confirm>
                        {{ __('processes.ui.actions.confirm', ['count' => $preview['visible'] - count($deselected) + $preview['hidden']]) }}
                    </x-filament::button>
                </div>
            @endif
        </x-filament::section>
    @endif
</div>
