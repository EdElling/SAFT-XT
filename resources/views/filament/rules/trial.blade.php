{{-- Ergebnis eines Probelaufs (RuleTrial, B-142 P2.2): Zeilen in Worten, eingerückt nach Tiefe der Kette. --}}
<div data-rule-trial style="font-size: .875rem;">
    @foreach ($lines as $line)
        <p data-tone="{{ $line['tone'] }}" style="margin: .15rem 0 .15rem {{ $line['depth'] * 1.25 }}rem; color: {{ match ($line['tone']) { 'danger' => 'var(--danger-600)', 'warning' => 'var(--warning-600)', 'success' => 'var(--success-700)', default => 'inherit' } }};">{{ $line['text'] }}</p>
    @endforeach
    <p style="margin-top: .5rem; color: var(--gray-500);">{{ __('rules.ui.trial.rolled_back') }}</p>
</div>
