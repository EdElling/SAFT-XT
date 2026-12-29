{{-- Deklarierte Wirkung (Nr. 49): Befehl und Tabelle; gilt zur Laufzeit statt der Rechte der startenden Person. --}}
<ul data-process-effect style="font-size: .875rem; margin: 0; padding-left: 1.25rem; list-style: disc;">
    @forelse ($entries as $entry)
        <li>{{ \App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm::effectLabel($entry, $targets) }}</li>
    @empty
        <li style="list-style: none; margin-left: -1.25rem; color: var(--gray-500);">–</li>
    @endforelse
</ul>
