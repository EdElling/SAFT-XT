<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Commands\Card;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\Ui\DynamicValueFormatter;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessDefinitions\Tables\ProcessDefinitionsTable;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\ProcessExpiry;
use App\Processes\ProcessFiles;
use App\Processes\ProcessFormat;
use App\Processes\ProcessService;
use App\Support\AppLocale;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Zustand einer Instanz (PROCESSES.md §7.7, §8.5): Fortschritt des laufenden Stücks (WorkProgress, Treiber wie bei den
 * Arbeiten), die Karte Vorschau mit Abwahl und Bestätigen sowie Abbrechen und Fortsetzen. Fragt nach, solange die
 * Instanz läuft.
 *
 * Die Vorschau zeigt nur Treffer, die die Person sieht (Zeilenrechte), die übrigen als Anzahl (hidden_hits); abwählen
 * lassen sich nur sichtbare (Entscheid 1 zu P1a.2). Gezeigt werden die Felder aus `show` des Blocks preview.
 */
class ProcessInstanceMonitor extends Component
{
    public const int PER_PAGE = 50;

    #[Locked]
    public int $instanceId;

    /** @var list<string> Schlüssel der abgewählten Treffer */
    public array $deselected = [];

    public int $page = 1;

    public function mount(int $instanceId): void
    {
        $this->instanceId = $instanceId;
        $instance = $this->instance();
        $this->authorize('view', $instance);

        // Ohne Cron (B-223): eine abgelaufene Instanz beim Öffnen abbrechen, damit die Seite den Stand zeigt.
        if ($instance->expired()) {
            app(ProcessExpiry::class)->expire($instance);
        }
    }

    public function toggle(string $id): void
    {
        $this->deselected = in_array($id, $this->deselected, true)
            ? array_values(array_diff($this->deselected, [$id]))
            : [...$this->deselected, $id];
    }

    public function goTo(int $page): void
    {
        $this->page = max(1, $page);
    }

    public function confirm(ProcessService $service): void
    {
        $this->control(fn (User $user): ProcessInstance => $service->confirm($this->instance(), $this->deselected, $user));
        $this->deselected = [];
    }

    public function cancel(ProcessService $service): void
    {
        $this->control(fn (User $user): ProcessInstance => $service->cancel($this->instance(), $user));
    }

    public function resume(ProcessService $service): void
    {
        $this->control(fn (User $user): ProcessInstance => $service->resume($this->instance(), $user));
    }

    /** @param  \Closure(User): ProcessInstance  $action */
    private function control(\Closure $action): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        try {
            $action($user);
        } catch (BusinessRuleException|AuthorizationException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }

        $this->dispatch('process-changed');
    }

    private function instance(): ProcessInstance
    {
        return ProcessInstance::query()->with(['process_version', 'work_item'])->findOrFail($this->instanceId);
    }

    public function render(): View
    {
        $instance = $this->instance();
        $user = Auth::user();
        $canControl = $user instanceof User && $user->can('update', $instance);
        $table = $instance->hitTable() === null ? null : app(CustomTableLookup::class)->byName($instance->hitTable());
        $preview = $instance->status === ProcessInstance::WAITING && $table !== null ? $this->preview($instance, $table) : null;
        $card = $table === null ? null : Card::preview(__('processes.ui.preview.title'), $table->name, $this->selectWhere($instance), $instance->uuid);

        return view('livewire.process-instance-monitor', [
            'instance' => $instance,
            'color' => ProcessDefinitionsTable::color($instance->status),
            'canControl' => $canControl,
            'canCancel' => $user instanceof User && $user->can('cancel', $instance),
            'canResume' => $canControl && $instance->status === ProcessInstance::PAUSED && ! $instance->stoppedByLimit(),
            'limitPaused' => $instance->stoppedByLimit(),
            'expires' => $instance->isOpen() && $instance->expires_at !== null ? AppLocale::dateTime($instance->expires_at) : null,
            'workId' => $instance->work_item_id,
            'counters' => $instance->counter(),
            'preview' => $preview,
            'dataUrl' => $card?->url(),
            'files' => $user instanceof User && $user->can('download', $instance) ? $this->files($instance) : [],
        ]);
    }

    /**
     * Sammeldateien der Instanz (B-142 P1b.2), solange es sie gibt.
     *
     * @return list<array{name: string, count: int, url: string}>
     */
    private function files(ProcessInstance $instance): array
    {
        $files = [];

        foreach (array_values((array) ($instance->files ?? [])) as $index => $entry) {
            if (is_array($entry) && ProcessFiles::file($instance, $index) !== null) {
                $files[] = ['name' => (string) $entry['name'], 'count' => (int) ($entry['count'] ?? 0), 'url' => route('processes.file', ['uuid' => $instance->uuid, 'index' => $index])];
            }
        }

        return $files;
    }

    /**
     * Sichtbare Treffer dieser Seite in der Reihenfolge der Auswahl.
     *
     * @return array{fields: list<CustomField>, rows: list<array{id: string, values: list<string|null>}>, visible: int, hidden: int, total: int, pages: int}
     */
    private function preview(ProcessInstance $instance, CustomTable $table): array
    {
        $order = array_map('strval', array_keys($instance->hitVersions()));
        $model = DynamicRecord::forTable($table);
        $key = $model->getKeyName();
        $visible = [];

        // Im Namen der Person (Zeilenrechte): nur Schlüssel, in Stücken unter der Grenze der Parameter je Abfrage.
        foreach (array_chunk($order, 1000) as $chunk) {
            foreach ($model->newQuery()->whereIn($key, $chunk)->pluck($key) as $id) {
                $visible[(string) $id] = true;
            }
        }

        $ids = array_values(array_filter($order, static fn (string $id): bool => isset($visible[$id])));
        $pages = max(1, (int) ceil(count($ids) / self::PER_PAGE));
        $this->page = min($this->page, $pages);
        $pageIds = array_slice($ids, ($this->page - 1) * self::PER_PAGE, self::PER_PAGE);
        $records = $pageIds === [] ? collect() : $model->newQuery()->whereIn($key, $pageIds)->get()->keyBy(static fn (DynamicRecord $record): string => (string) $record->getKey());
        $fields = $this->previewFields($instance, $table);

        return [
            'fields' => $fields,
            'rows' => array_values(array_filter(array_map(static fn (string $id): ?array => isset($records[$id]) ? [
                'id' => $id,
                'values' => array_map(static fn (CustomField $field): ?string => DynamicValueFormatter::display($field, $records[$id]), $fields),
            ] : null, $pageIds))),
            'visible' => count($ids),
            'hidden' => (int) $instance->hidden_hits,
            'total' => count($order),
            'pages' => $pages,
        ];
    }

    /** @return list<CustomField> Felder aus `show`, sonst die ersten drei der Tabelle */
    private function previewFields(ProcessInstance $instance, CustomTable $table): array
    {
        $show = [];

        foreach ((array) ($instance->process_version?->document()['steps'] ?? []) as $block) {
            if (is_array($block) && ($block['block'] ?? null) === ProcessFormat::PREVIEW) {
                $show = array_values(array_filter((array) ($block['show'] ?? []), 'is_string'));
            }
        }

        $fields = $table->fields->keyBy('name');
        $chosen = array_values(array_filter(array_map(static fn (string $name): ?CustomField => $fields->get($name), $show)));

        return $chosen !== [] ? $chosen : $table->fields->take(3)->values()->all();
    }

    private function selectWhere(ProcessInstance $instance): string
    {
        foreach ((array) ($instance->process_version?->document()['steps'] ?? []) as $block) {
            if (is_array($block) && ($block['block'] ?? null) === ProcessFormat::SELECT) {
                return (string) ($block['where'] ?? '');
            }
        }

        return '';
    }
}
