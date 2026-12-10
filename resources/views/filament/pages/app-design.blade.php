{{-- App gestalten (B-051 P6b.1a, APPS.md §7.1): Schritte | Fachkonzept und Entwürfe | Vorschau; das Gespräch im
     Andockfenster (Nr. 67). Das Anwenden ist Arbeit; die Seite fragt alle 2 s nach, solange sie läuft. --}}
<x-filament-panels::page>
    <style>
        .saft-design { display: grid; grid-template-columns: minmax(14rem, 20rem) minmax(0, 1fr); gap: 1.25rem; align-items: start; }
        @media (max-width: 1024px) { .saft-design { grid-template-columns: minmax(0, 1fr); } }
        .saft-design .side { display: flex; flex-direction: column; gap: 1rem; font-size: .875rem; min-width: 0; }
        .saft-design .card { border: 1px solid var(--gray-200); border-radius: .75rem; padding: .75rem .9rem; display: flex; flex-direction: column; gap: .5rem; }
        .dark .saft-design .card { border-color: var(--gray-700); }
        .saft-design .steps { list-style: none; display: flex; flex-direction: column; gap: .3rem; }
        .saft-design .steps li { display: flex; align-items: center; gap: .5rem; }
        .saft-design .steps li.later { color: var(--gray-400); }
        .saft-design .steps .badge { font-size: .7rem; padding: .05rem .4rem; border-radius: 999px; background: var(--gray-100); color: var(--gray-600); }
        .dark .saft-design .steps .badge { background: var(--gray-800); color: var(--gray-300); }
        .saft-design .steps .active { font-weight: 600; }
        .saft-design .drafts .item { display: flex; align-items: center; gap: .25rem; border-radius: .4rem; }
        .saft-design .drafts .item button.open { flex: 1; text-align: start; padding: .3rem .45rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .saft-design .drafts .item:hover, .saft-design .drafts .item.active { background: var(--gray-100); }
        .dark .saft-design .drafts .item:hover, .dark .saft-design .drafts .item.active { background: var(--gray-800); }
        .saft-design .note { font-size: .8rem; color: var(--gray-500); }
        .saft-design .concept { max-height: 16rem; overflow: auto; font-size: .8rem; }
        .saft-design .concept h1, .saft-design .concept h2, .saft-design .concept h3 { font-weight: 600; margin-top: .4rem; }
        .saft-design .concept ul { list-style: disc; padding-inline-start: 1.2rem; }
        .saft-design .preview { min-width: 0; font-size: .875rem; display: flex; flex-direction: column; gap: .75rem; }
        .saft-design .preview table { width: 100%; border-collapse: collapse; font-size: .8rem; }
        .saft-design .preview td { padding: .15rem .4rem; border-bottom: 1px solid var(--gray-200); vertical-align: top; }
        .dark .saft-design .preview td { border-color: var(--gray-700); }
        .saft-design .preview td.detail { color: var(--gray-500); font-family: ui-monospace, monospace; overflow-wrap: anywhere; }
        .saft-design .plan li { display: flex; gap: .5rem; }
    </style>

    <div class="saft-design" data-app-design="{{ $record?->id ?? 'new' }}" @if ($applyWorkId !== null) wire:poll.2s="pollApply" @endif>
        <div class="side">
            <section class="card" data-design-steps>
                <strong>{{ __('app_design.steps.heading') }}</strong>
                <ol class="steps">
                    @foreach ($steps as $step)
                        <li class="{{ $step['state'] === 'later' ? 'later' : '' }}" data-design-step="{{ $step['key'] }}" data-state="{{ $step['state'] }}">
                            <span class="{{ $step['state'] !== 'later' ? 'active' : '' }}">{{ $loop->iteration }}. {{ $step['label'] }}</span>
                            <span class="badge">{{ __('app_design.steps.state_'.$step['state']) }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="card" data-design-concept>
                <strong>{{ __('app_design.concept.title') }}</strong>
                @if ($concept === null)
                    <p class="note" data-design-concept-empty>{{ __('app_design.concept.empty') }}</p>
                @else
                    <p class="note" data-design-concept-version="{{ $concept->version }}">
                        {{ __('app_design.concept.version', ['version' => $concept->version, 'date' => $concept->created_at?->format('d.m.Y H:i'), 'person' => $concept->user?->name ?? '–']) }}
                        @if (filled($concept->source_name)) · {{ $concept->source_name }} @endif
                    </p>
                    <div class="concept prose dark:prose-invert">{!! $conceptHtml !!}</div>
                    @if ($versions->count() > 1)
                        <details data-design-concept-versions>
                            <summary class="note" style="cursor: pointer">{{ trans_choice('app_design.concept.versions', $versions->count(), ['count' => $versions->count()]) }}</summary>
                            <ul class="note">
                                @foreach ($versions as $version)
                                    <li>{{ __('app_design.concept.version', ['version' => $version->version, 'date' => $version->created_at?->format('d.m.Y H:i'), 'person' => $version->user?->name ?? '–']) }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                @endif
            </section>

            @if ($record === null)
                <section class="card drafts" data-design-drafts>
                    <div style="display: flex; align-items: center; justify-content: space-between">
                        <strong>{{ __('app_design.drafts.title') }}</strong>
                        <x-filament::link tag="button" size="sm" icon="heroicon-m-plus" wire:click="resetAssistant" data-design-draft-new>{{ __('app_design.drafts.new') }}</x-filament::link>
                    </div>
                    @forelse ($drafts as $item)
                        <div class="item @if ($session?->id === $item->id) active @endif" wire:key="design-draft-{{ $item->id }}">
                            <button type="button" class="open" wire:click="openDraft({{ $item->id }})" title="{{ $item->title }}" data-design-draft="{{ $item->id }}">{{ $item->title }}</button>
                            {{ ($this->deleteDraftAction)(['id' => $item->id]) }}
                        </div>
                    @empty
                        <p class="note">{{ __('app_design.drafts.none') }}</p>
                    @endforelse
                </section>
            @endif
        </div>

        <section class="preview" data-design-preview>
            @if ($applyWorkId !== null)
                <div data-design-applying>
                    <p class="note" style="margin-bottom: .5rem">{{ __($record === null ? 'app_design.apply.creating' : 'app_design.apply.extending') }}</p>
                    @livewire(\App\Livewire\WorkProgress::class, ['workId' => $applyWorkId], key('design-apply-'.$applyWorkId))
                </div>
            @endif

            @if (! $available)
                <p class="text-sm text-warning-700 dark:text-warning-400" data-design-unavailable>{{ __('app_design.unavailable') }}</p>
            @endif

            @if ($model === [])
                <p class="note" data-design-no-preview>{{ __($record === null ? 'app_design.preview.empty_new' : 'app_design.preview.empty_extend') }}</p>
            @else
                @if ($record === null && filled($model['app']['prefix'] ?? null))
                    <p class="text-base font-semibold" data-design-app-name>
                        {{ ($model['app']['name'] ?? [])[app()->getLocale()] ?? collect($model['app']['name'] ?? [])->first() ?? '' }}
                        <span class="font-normal text-gray-500">({{ __('apps.prefix') }}: {{ $model['app']['prefix'] }})</span>
                    </p>
                @endif

                @if ($pending)
                    <p class="text-sm text-success-700 dark:text-success-400" data-design-pending>{{ __($record === null ? 'app_design.preview.pending_new' : 'app_design.preview.pending_extend') }}</p>
                @endif

                @if ($problems !== [])
                    <div class="rounded-lg bg-danger-50 p-3 text-danger-700 dark:bg-danger-500/10 dark:text-danger-400" data-design-problems>
                        <p class="font-semibold">{{ __('app_design.preview.problems') }}</p>
                        <ul style="list-style: disc; padding-inline-start: 1.5rem;">@foreach ($problems as $problem)<li>{{ $problem }}</li>@endforeach</ul>
                    </div>
                @endif

                @if ($record !== null && $planSteps !== [])
                    <div data-design-plan>
                        <p class="font-semibold">{{ __('app_design.preview.plan') }}</p>
                        <ul class="plan">
                            @foreach ($planSteps as $step)
                                <li data-design-plan-step="{{ $step['kind'] }}:{{ $step['action'] }}"><span>{{ $step['action'] === 'create' ? '+' : '~' }}</span> {{ $step['label'] }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($diagram !== null)
                    <div wire:key="design-diagram-{{ md5($diagram['expanded']) }}" data-design-diagram="{{ md5($diagram['expanded']) }}">
                        @include('filament.partials.data-model-diagram', $diagram)
                    </div>
                @endif

                @foreach ($preview as $table)
                    <details @if ($loop->first) open @endif data-design-table="{{ $table['name'] }}">
                        <summary style="cursor: pointer">
                            <strong>{{ $table['label'] }}</strong>
                            <span class="note">({{ $table['name'] }}, {{ trans_choice('app_design.lines.fields', count($table['fields']), ['count' => count($table['fields'])]) }})</span>
                            @if ($record !== null)
                                <span class="note">· {{ ($table['new'] ?? false) ? __('app_design.preview.new_table') : __('app_design.preview.new_fields') }}</span>
                            @endif
                        </summary>
                        <table>
                            @foreach ($table['fields'] as $field)
                                <tr>
                                    <td>{{ $field['label'] }} <span class="note">({{ $field['name'] }})</span></td>
                                    <td>{{ $field['type'] }}</td>
                                    <td class="detail">{{ $field['detail'] }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </details>
                @endforeach
            @endif
        </section>
    </div>

    @include('filament.assistant.dock', ['assistant' => $assistant])
</x-filament-panels::page>
