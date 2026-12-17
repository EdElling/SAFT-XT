<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\PersonSchema;
use App\Commands\DataLevel;
use App\Commands\Work\WorkStart;
use App\Models\CustomTable;
use App\Models\DocumentTemplate;
use App\Models\Report;
use App\Processes\ProcessFormat;
use App\Processes\WorkParams;
use App\Reports\ReportRunner;
use App\Work\WorkRegistry;

/**
 * `app_objects` (B-051 P6a.2b): was die Befehle aus P4 nennen, als Metadaten (Stufe 0): Auswertungen, die die Person
 * ausführen darf (Schlüssel für `report.run`, eigene für `report.update`/`report.delete`), Dokumentvorlagen (Name für
 * `document.generate`, ob sie versenden kann), startbare Arbeiten (Kennung, Parameter, Wirkung) und je Tabelle, ob
 * Export und Import freigegeben sind. Nie Datensätze.
 */
final readonly class AppObjectsTool implements AgentTool
{
    public function __construct(private PersonSchema $schema, private ReportRunner $reports, private WorkRegistry $works) {}

    public function name(): string
    {
        return 'app_objects';
    }

    public function description(): string
    {
        return 'Objects of the current app that steps of a run or process can name: saved reports the person may run (key '
            .'for report.run, "own" ones she may also change or delete), document templates (name for document.generate, '
            .'"can_send" when the template has an address for sending), jobs that can be started (type for work.start with '
            .'their params and effect; a proposal only starts jobs with effect "read") and the tables with export or import '
            .'enabled. Never records.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'additionalProperties' => false, 'properties' => (object) []];
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function modes(): array
    {
        return [AgentMode::Data, AgentMode::Design];
    }

    /** Im Modus Daten und auf der Seite eines Prozesses (B-051 P6b.2a). */
    public function available(AgentContext $context): bool
    {
        return $context->appId !== null && $context->sessionId !== null && ($context->mode === AgentMode::Data || $context->draftKind() === ProcessFormat::PROCESS);
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $user = $context->user;
        $appId = (int) $context->appId;
        $visible = array_map(static fn (array $table): string => (string) $table['name'], $this->schema->tables($user, $appId));

        $names = CustomTable::query()->where('app_id', $appId)->pluck('name', 'id')->all();
        $reports = Report::query()->visibleTo($user)->where('app_id', $appId)->orderBy('name')->get()
            ->filter(fn (Report $report): bool => $this->reports->canRun($report, $user))
            ->map(static fn (Report $report): array => [
                'key' => $report->uuid,
                'name' => $report->name,
                'table' => $names[(int) (((array) $report->definition)['base'] ?? 0)] ?? null,
                'own' => $report->isOwnedBy($user) && ! $report->is_shared,
            ])->values()->all();

        $templates = DocumentTemplate::query()->with('customTable')->where('app_id', $appId)->where('is_active', true)->orderBy('name')->get()
            ->filter(static fn (DocumentTemplate $template): bool => in_array((string) $template->customTable?->name, $visible, true))
            ->map(static fn (DocumentTemplate $template): array => [
                'name' => $template->name,
                'table' => $template->customTable?->name,
                'can_send' => filled($template->email_to),
            ])->values()->all();

        $works = [];

        foreach ($this->works->startable() as $key => $type) {
            $works[] = [
                'type' => $key,
                'label' => $type->label(),
                'effect' => WorkStart::effectOf($type),
                'params' => array_map(static fn (array $spec): array => ['name' => $spec['name'], 'label' => $spec['label'], 'type' => $spec['type'], 'required' => $spec['required']], WorkParams::specs($type)),
            ];
        }

        $tables = CustomTable::query()->where('app_id', $appId)->whereIn('name', $visible)->orderBy('name')->get()
            ->filter(static fn (CustomTable $table): bool => $table->export_enabled || ($table->import_enabled && ! $table->isExternal()))
            ->map(static fn (CustomTable $table): array => [
                'table' => $table->name,
                'export' => (bool) $table->export_enabled,
                'import' => $table->import_enabled && ! $table->isExternal(),
            ])->values()->all();

        return new ToolOutcome(['reports' => $reports, 'templates' => $templates, 'works' => $works, 'tables' => $tables]);
    }
}
