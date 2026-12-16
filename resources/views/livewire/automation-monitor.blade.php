{{-- Sicht „Handlungsbedarf“ (B-273 W3, Nr. 107): je Abschnitt Zahl, letzte Einträge, Link auf die gefilterte Liste. --}}
<div style="display:grid;gap:1.5rem" data-automation-monitor>
    @php($failed = $sections['failed'])
    <x-filament::section compact data-automation-section="failed">
        <x-slot name="heading">{{ __('automation.monitor.failed', ['count' => $failed['count'], 'days' => $days]) }}</x-slot>
        @if ($failed['count'] > 0)
            <x-slot name="afterHeader">
                <x-filament::link :href="$this->instancesUrl($app, ['failed'])" size="sm">{{ __('automation.monitor.show_all') }}</x-filament::link>
            </x-slot>
        @endif
        @include('livewire.partials.automation-monitor-instances', ['items' => $failed['items']])
    </x-filament::section>

    @php($held = $sections['held'])
    <x-filament::section compact data-automation-section="held">
        <x-slot name="heading">{{ __('automation.monitor.held', ['count' => $held['count']]) }}</x-slot>
        @if ($held['count'] > 0)
            <x-slot name="afterHeader">
                <x-filament::link :href="$this->instancesUrl($app, ['paused', 'running', 'waiting'])" size="sm">{{ __('automation.monitor.show_all') }}</x-filament::link>
            </x-slot>
        @endif
        @include('livewire.partials.automation-monitor-instances', ['items' => $held['items']])
    </x-filament::section>

    <x-filament::section compact data-automation-section="approvals">
        <x-slot name="heading">{{ __('automation.monitor.approvals', ['count' => $sections['approvals']->count()]) }}</x-slot>
        @forelse ($sections['approvals'] as $definition)
            <div class="saft-automation-list">
                <div>
                    <x-filament::link :href="$this->definitionUrl($definition)">{{ $definition->displayName() }}</x-filament::link>
                    <span class="saft-automation-tile-meta">· {{ __('automation.kinds.'.$definition->kind) }} · {{ $definition->approval_problem }}</span>
                </div>
            </div>
        @empty
            <p class="saft-automation-tile-meta">{{ __('automation.monitor.none') }}</p>
        @endforelse
    </x-filament::section>

    @if ($sections['requests'] !== null)
        <x-filament::section compact data-automation-section="requests">
            <x-slot name="heading">{{ __('automation.monitor.requests', ['count' => $sections['requests']->count()]) }}</x-slot>
            @if ($sections['requests']->isNotEmpty())
                <x-slot name="afterHeader">
                    <x-filament::link :href="$this->requestsUrl($app)" size="sm">{{ __('automation.monitor.show_all') }}</x-filament::link>
                </x-slot>
            @endif
            @forelse ($sections['requests'] as $definition)
                <div class="saft-automation-list">
                    <div>
                        <x-filament::link :href="$this->definitionUrl($definition)">{{ $definition->displayName() }}</x-filament::link>
                        <span class="saft-automation-tile-meta">· {{ $definition->owner?->name ?? '–' }} · {{ $this->dateTime($definition->requested_at) }}</span>
                    </div>
                </div>
            @empty
                <p class="saft-automation-tile-meta">{{ __('automation.monitor.none') }}</p>
            @endforelse
        </x-filament::section>
    @endif

    @if ($sections['rules'] !== null)
        <x-filament::section compact data-automation-section="rules">
            <x-slot name="heading">{{ __('automation.monitor.rules', ['count' => count($sections['rules']), 'days' => $days]) }}</x-slot>
            @forelse ($sections['rules'] as $rule)
                <div class="saft-automation-list">
                    <div>
                        <x-filament::link :href="$this->definitionUrl($rule['definition'])">{{ $rule['definition']->displayName() }}</x-filament::link>
                        <span class="saft-automation-tile-meta">· {{ trans_choice('automation.monitor.rule_errors', $rule['count'], ['count' => $rule['count']]) }} · {{ $this->dateTime($rule['at']) }}@if (filled($rule['message'])) · {{ $rule['message'] }}@endif</span>
                    </div>
                </div>
            @empty
                <p class="saft-automation-tile-meta">{{ __('automation.monitor.none') }}</p>
            @endforelse
        </x-filament::section>
    @endif
</div>
