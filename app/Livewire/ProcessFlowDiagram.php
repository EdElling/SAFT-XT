<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\ProcessInstance;
use App\Processes\Diagram\FlowDiagram;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** Ablaufbild auf der Seite einer Instanz (B-287, ARCHITECTURE Nr. 120): fragt nach, solange die Instanz läuft. */
class ProcessFlowDiagram extends Component
{
    #[Locked]
    public int $instanceId;

    public function mount(int $instanceId): void
    {
        $this->instanceId = $instanceId;
    }

    /** Nach Bestätigen, Abbrechen oder Fortsetzen neu zeichnen. */
    #[On('process-changed')]
    public function refreshDiagram(): void {}

    public function render(): View
    {
        $instance = ProcessInstance::query()->findOrFail($this->instanceId);
        $this->authorize('view', $instance);

        return view('livewire.process-flow-diagram', [
            'running' => $instance->status === ProcessInstance::RUNNING || $instance->waitsForWork(),
            'status' => (string) __('processes.status.'.$instance->displayStatus(true)),
            'diagram' => app(FlowDiagram::class)->forInstance($instance),
        ]);
    }
}
