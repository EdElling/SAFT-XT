{{-- Wer darf was (B-273 W4, Nr. 108): Zeilen Läufe, Prozesse und Regel-Knöpfe nach Gruppen, Spalten Rollen der App. --}}
@php
    use App\Filament\Pages\RoleSimulationPage;
    use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
    use App\Processes\StartSource;

    $kinds = ['run' => __('automation.kinds.run'), 'process' => __('automation.kinds.process'), 'rule' => __('automation.kinds.rule')];
    $icons = [
        StartSource::Direct->value => ['heroicon-o-check-circle', 'var(--success-600)', __('automation.rights.start_direct')],
        StartSource::Group->value => ['heroicon-o-rectangle-group', 'var(--info-600)', __('automation.rights.start_group')],
        StartSource::Manage->value => ['heroicon-o-shield-check', 'var(--gray-400)', __('automation.rights.start_manage')],
    ];
@endphp
<x-filament-panels::page>
    @if ($matrix === null)
        <x-filament::section>
            <p data-automation-no-app>{{ __('automation.no_app') }}</p>
        </x-filament::section>
    @elseif ($matrix['sections'] === [])
        <x-filament::section data-rights-empty>
            <x-slot name="heading">{{ __('automation.rights.empty') }}</x-slot>
            <p style="color: var(--gray-500);">{{ __('automation.rights.empty_help') }}</p>
        </x-filament::section>
    @else
        <x-filament::section>
            <div style="overflow-x: auto;">
                <table data-rights-matrix style="width: 100%; border-collapse: collapse; font-size: .875rem;">
                    <thead>
                        <tr style="text-align: left; border-bottom: 1px solid var(--gray-200);">
                            <th style="padding: .5rem;">{{ __('automation.rights.definition') }}</th>
                            @foreach ($matrix['roles'] as $role)
                                <th data-rights-role="{{ $role['name'] }}" style="padding: .5rem; text-align: center; white-space: nowrap;">
                                    {{ $role['name'] }}
                                    @if ($role['manages'])
                                        <div style="font-weight: normal; color: var(--gray-500); font-size: .75rem;">{{ __('automation.rights.manages') }}</div>
                                    @endif
                                </th>
                            @endforeach
                            <th style="padding: .5rem;">{{ __('automation.rights.effect') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($matrix['sections'] as $section)
                            <tr data-rights-section>
                                <td colspan="{{ count($matrix['roles']) + 2 }}" style="padding: .75rem .5rem .25rem; font-weight: 600;">{{ $section['title'] }}</td>
                            </tr>
                            @foreach ($section['rows'] as $row)
                                <tr data-rights-row="{{ $row['definition']->key }}" style="border-top: 1px solid var(--gray-100); vertical-align: top; {{ $row['active'] ? '' : 'opacity: .6;' }}">
                                    <td style="padding: .5rem;">
                                        <div>{{ $row['definition']->displayName() }}</div>
                                        <div style="color: var(--gray-500); font-size: .75rem;">
                                            {{ $kinds[$row['kind']] ?? $row['kind'] }}@unless ($row['active']) · {{ __('automation.rights.inactive') }}@endunless
                                        </div>
                                    </td>
                                    @foreach ($row['cells'] as $i => $cell)
                                        <td data-rights-cell="{{ $matrix['roles'][$i]['name'] }}" style="padding: .5rem; text-align: center; white-space: nowrap;">
                                            @foreach ($cell['start'] as $source)
                                                <span data-rights-start="{{ $source->value }}" title="{{ $icons[$source->value][2] }}" style="display: inline-flex;">
                                                    <x-filament::icon :icon="$icons[$source->value][0]" :label="$icons[$source->value][2]" style="width: 1.25rem; height: 1.25rem; color: {{ $icons[$source->value][1] }};" />
                                                </span>
                                            @endforeach
                                            @if ($cell['task'])
                                                <span data-rights-task title="{{ __('automation.rights.task_help') }}" style="display: inline-flex;">
                                                    <x-filament::badge color="warning" size="sm">{{ __('automation.rights.task') }}</x-filament::badge>
                                                </span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td data-rights-effect style="padding: .5rem;">
                                        @if (! $row['approved'])
                                            <span style="color: var(--gray-500);">{{ __('automation.rights.not_approved') }}</span>
                                        @elseif ($row['effect'] === [])
                                            <span style="color: var(--gray-500);">–</span>
                                        @else
                                            @foreach ($row['effect'] as $entry)
                                                <div>{{ ProcessDefinitionForm::effectLabel($entry, $targets) }}</div>
                                            @endforeach
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($matrix['roles'] === [])
                <p data-rights-no-roles style="margin-top: .75rem; color: var(--gray-500);">{{ __('automation.rights.no_roles') }}</p>
            @endif
        </x-filament::section>

        <div data-rights-legend style="display: flex; flex-wrap: wrap; gap: 1.25rem; font-size: .875rem; color: var(--gray-600);">
            @foreach ($icons as $value => [$icon, $color, $label])
                <span style="display: inline-flex; align-items: center; gap: .35rem;">
                    <x-filament::icon :icon="$icon" style="width: 1.25rem; height: 1.25rem; color: {{ $color }};" />
                    {{ $label }}
                </span>
            @endforeach
            <span style="display: inline-flex; align-items: center; gap: .35rem;">
                <x-filament::badge color="warning" size="sm">{{ __('automation.rights.task') }}</x-filament::badge>
                {{ __('automation.rights.task_help') }}
            </span>
        </div>

        <p data-rights-footnote style="font-size: .875rem; color: var(--gray-500);">
            {{ __('automation.rights.footnote') }}
            @if (RoleSimulationPage::canAccess())
                <x-filament::link :href="RoleSimulationPage::getUrl()">{{ __('automation.rights.view_as_role') }}</x-filament::link>
            @endif
        </p>
    @endif
</x-filament-panels::page>
