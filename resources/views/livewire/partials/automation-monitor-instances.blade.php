@forelse ($items as $instance)
    <div class="saft-automation-list">
        <div>
            <x-filament::link :href="$this->instanceUrl($instance)">{{ $instance->displayName() }}</x-filament::link>
            <x-filament::badge :color="$this->statusColor($instance)" size="sm" style="display:inline-flex">{{ $this->statusLabel($instance) }}</x-filament::badge>
            <span class="saft-automation-tile-meta">{{ $this->dateTime($instance->finished_at ?? $instance->started_at) }}@if (\App\Processes\Validity::ofInstance($instance) !== \App\Processes\Validity::Everyone) · {{ \App\Processes\Validity::text($instance) }}@endif @if ($instance->user) · {{ $instance->user->name }}@endif @if (filled($instance->message)) · {{ \Illuminate\Support\Str::limit($instance->message, 120) }}@endif</span>
        </div>
    </div>
@empty
    <p class="saft-automation-tile-meta">{{ __('automation.monitor.none') }}</p>
@endforelse
