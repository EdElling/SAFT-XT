{{-- Ablaufbild einer Instanz (App\Livewire\ProcessFlowDiagram). --}}
<div @if ($running) wire:poll.3s @endif data-process-diagram>
    @include('filament.processes.diagram', ['diagram' => $diagram, 'status' => $status])
</div>
