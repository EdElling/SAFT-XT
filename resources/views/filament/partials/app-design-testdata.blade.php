{{-- Schritt „Testdaten“ der Seite „App gestalten“ (B-241, ARCHITECTURE Nr. 75): Tabellen in der Reihenfolge von SAFT
     mit Häkchen und Anzahl, Hinweis an die KI, „Testdaten erzeugen“; darunter die vorhandenen Testdaten mit „Testdaten
     entfernen“. Beides ist Arbeit; die Seite fragt alle 2 s nach, solange sie läuft. --}}
<div class="testdata" data-testdata @if ($testDataWorkId !== null) wire:poll.2s="pollTestData" @endif>
    <style>
        .saft-design .testdata { display: flex; flex-direction: column; gap: .75rem; }
        .saft-design .testdata td, .saft-design .testdata th { padding: .3rem .4rem; border-bottom: 1px solid var(--gray-200); vertical-align: middle; text-align: start; }
        .dark .saft-design .testdata td, .dark .saft-design .testdata th { border-color: var(--gray-700); }
        .saft-design .testdata th { font-weight: 600; font-size: .75rem; color: var(--gray-500); }
        .saft-design .testdata tr.blocked td { color: var(--gray-400); }
        .saft-design .testdata tr.blocked td.reason { color: var(--warning-600); }
        .dark .saft-design .testdata tr.blocked td.reason { color: var(--warning-400); }
        .saft-design .testdata input[type=number] { width: 5rem; }
        .saft-design .testdata textarea { width: 100%; min-height: 4rem; border: 1px solid var(--gray-300); border-radius: .5rem; padding: .4rem .6rem; background: transparent; }
        .dark .saft-design .testdata textarea { border-color: var(--gray-600); }
    </style>

    <p class="text-base font-semibold" data-design-step-heading>{{ __('app_design.steps.testdata') }}</p>
    <p class="note">{{ __('app_design.testdata.intro') }}</p>

    @if ($testDataWorkId !== null)
        <div data-testdata-working>
            @livewire(\App\Livewire\WorkProgress::class, ['workId' => $testDataWorkId], key('design-testdata-'.$testDataWorkId))
        </div>
    @endif

    @if (! $available)
        <p class="text-sm text-warning-700 dark:text-warning-400" data-testdata-unavailable>{{ __('app_design.testdata.unavailable') }}</p>
    @endif

    @if ($testDataTables === [])
        <p class="note" data-testdata-no-tables>{{ __('app_design.testdata.no_tables') }}</p>
    @else
        @if (collect($testDataTables)->every(fn (array $t): bool => $t['reason'] !== null || $t['max'] === 0))
            <p class="text-sm text-warning-700 dark:text-warning-400" data-testdata-none-selectable>{{ __('app_design.testdata.none_selectable') }}</p>
        @endif
        <table data-testdata-tables>
            <thead>
                <tr>
                    <th></th>
                    <th>{{ __('app_design.testdata.columns.table') }}</th>
                    <th>{{ __('app_design.testdata.columns.existing') }}</th>
                    <th>{{ __('app_design.testdata.columns.count') }}</th>
                    <th>{{ __('app_design.testdata.columns.note') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($testDataTables as $table)
                    @php($blocked = $table['reason'] !== null || $table['max'] === 0)
                    <tr @class(['blocked' => $blocked]) data-testdata-table="{{ $table['name'] }}" wire:key="testdata-{{ $table['name'] }}">
                        <td>
                            <x-filament::input.checkbox wire:model.live="testData.{{ $table['name'] }}.on" :disabled="$blocked || ! $available || $testDataWorkId !== null" data-testdata-pick="{{ $table['name'] }}" />
                        </td>
                        <td>{{ $table['label'] }} <span class="note">({{ $table['name'] }})</span></td>
                        <td>{{ $table['test'] }}</td>
                        <td>
                            <x-filament::input.wrapper :disabled="$blocked || ! $available || $testDataWorkId !== null">
                                <x-filament::input type="number" min="1" :max="max(1, $table['max'])" wire:model="testData.{{ $table['name'] }}.count" :disabled="$blocked || ! $available || $testDataWorkId !== null" data-testdata-count="{{ $table['name'] }}" />
                            </x-filament::input.wrapper>
                        </td>
                        <td @class(['note', 'reason' => $blocked])>
                            @if ($table['reason'] !== null)
                                <span data-testdata-reason="{{ $table['name'] }}">{{ $table['reason'] }}</span>
                            @elseif ($table['max'] === 0)
                                {{ __('app_design.testdata.full', ['max' => $testDataLimits['table']]) }}
                            @elseif ($table['links'] !== [])
                                {{ __('app_design.testdata.links', ['fields' => implode(', ', $table['links'])]) }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="note">{{ __('app_design.testdata.limits', ['table' => $testDataLimits['table'], 'run' => $testDataLimits['run']]) }}</p>

        <label class="flex flex-col gap-1">
            <span class="font-semibold">{{ __('app_design.testdata.hint') }}</span>
            <textarea wire:model="testDataHint" maxlength="1000" placeholder="{{ __('app_design.testdata.hint_placeholder') }}" @disabled(! $available || $testDataWorkId !== null) data-testdata-hint></textarea>
        </label>

        <div>
            <x-filament::button wire:click="createTestData" icon="heroicon-o-sparkles" :disabled="! $available || $testDataWorkId !== null" data-testdata-create>
                {{ __('app_design.testdata.create') }}
            </x-filament::button>
        </div>
    @endif

    <section class="card" data-testdata-existing>
        <strong>{{ __('app_design.testdata.existing') }}</strong>
        @if ($testDataTotal === 0)
            <p class="note" data-testdata-none>{{ __('app_design.testdata.none') }}</p>
        @else
            <p data-testdata-total="{{ $testDataTotal }}">{{ trans_choice('app_design.testdata.total', $testDataTotal, ['count' => $testDataTotal]) }}</p>
        @endif
        @if ($testDataLatest !== null)
            <p class="note" data-testdata-latest>{{ __('app_design.testdata.latest', ['date' => $testDataLatest['at'], 'person' => $testDataLatest['person']]) }}@if (filled($testDataLatest['hint'])) · {{ __('app_design.testdata.hint') }}: {{ $testDataLatest['hint'] }}@endif</p>
            @if ($testDataLatest['skipped'] !== [])
                <details data-testdata-skipped>
                    <summary class="note" style="cursor: pointer">{{ trans_choice('app_design.testdata.skipped', $testDataLatest['skipped_count'], ['count' => $testDataLatest['skipped_count']]) }}</summary>
                    <ul class="note" style="list-style: disc; padding-inline-start: 1.5rem;">@foreach ($testDataLatest['skipped'] as $line)<li>{{ $line }}</li>@endforeach</ul>
                </details>
            @endif
        @endif
        @if ($testDataTotal > 0)
            <div>{{ $this->removeTestDataAction }}</div>
        @endif
    </section>
</div>
