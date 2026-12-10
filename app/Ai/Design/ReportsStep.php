<?php

declare(strict_types=1);

namespace App\Ai\Design;

use App\Apps\Definition\DefinitionParts;
use App\Apps\Definition\References;
use App\Apps\Update\ChangePlan;
use App\Apps\Update\ChangeStep;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\Report;
use App\Models\User;
use App\Navigation\SystemMenus;
use App\Reports\Editor\DesignerState;
use App\Reports\InvalidReportException;
use App\Reports\ReportRunner;
use Illuminate\Support\Str;

/**
 * Schritt „Auswertungen“ (B-051 P6b.1b, APPS.md §7.1.3 Schritt 2): Jeder Eintrag ist eine Auswertung, die der
 * Auswertungs-Assistent im Gespräch gebaut hat (Werkzeug `report_draft`), mit Titel, Beschreibung und dem Zustand des
 * Editors. Eingefügt werden sie als geteilte Auswertungen mit einem Eintrag im Untermenü „Auswertungen“ der App
 * (angelegt, wenn es fehlt). Nur Hinzufügen: vorhandene Auswertungen ändert oder entfernt dieser Schritt nicht.
 */
final readonly class ReportsStep implements DesignStep
{
    public const string KEY = 'reports';

    /** Höchstens so viele Auswertungen je Vorschlag. */
    public const int MAX_ITEMS = 5;

    public function __construct(
        private ReportRunner $runner,
        private DefinitionParts $parts,
    ) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function permission(): string
    {
        return 'reports.create';
    }

    public function merge(array $definition, array $items, App $app, User $user): array
    {
        $problems = [];

        if ($items === []) {
            return ['definition' => $definition, 'problems' => [__('app_design.reports.errors.empty')]];
        }

        if (count($items) > self::MAX_ITEMS) {
            $problems[] = __('app_design.reports.errors.too_many', ['max' => self::MAX_ITEMS]);
        }

        $menus = (array) ($definition['menus'] ?? []);
        $root = collect($menus)->filter(static fn (array $m): bool => ($m['parent'] ?? null) === null)->sortBy('sort_order')->first();

        if ($root === null) {
            return ['definition' => $definition, 'problems' => [__('app_design.reports.errors.no_menu')]];
        }

        $group = collect($menus)->first(static fn (array $m): bool => ($m['system_key'] ?? null) === SystemMenus::REPORTS && ($m['parent'] ?? null) === $root['path']);

        if ($group === null) {
            $texts = SystemMenus::texts(SystemMenus::REPORTS);
            $group = [
                'key' => (string) Str::uuid(),
                'path' => $root['path'].' › '.References::defaultLabel($texts),
                'parent' => $root['path'],
                'system_key' => SystemMenus::REPORTS,
                'label' => $texts,
                'icon' => 'heroicon-o-presentation-chart-bar',
                'permission_name' => null,
                'sort_order' => (int) collect($menus)->where('parent', $root['path'])->max('sort_order') + 10,
                'is_active' => true,
                'target' => ['type' => 'group'],
            ];
            $menus[] = $group;
        }

        $sort = (int) collect($menus)->where('parent', $group['path'])->max('sort_order');
        $seen = [];

        foreach ($items as $item) {
            $title = trim((string) ($item['title'] ?? ''));
            $label = $title === '' ? '?' : $title;

            if ($title === '' || mb_strlen($title) > 100) {
                $problems[] = __('app_design.reports.errors.title', ['title' => $label]);

                continue;
            }

            if (in_array(mb_strtolower($title), $seen, true) || Report::query()->where('name', $title)->exists()) {
                $problems[] = __('app_design.reports.errors.name_taken', ['title' => $title]);

                continue;
            }

            $seen[] = mb_strtolower($title);
            [$report] = DesignerState::fromArray((array) ($item['state'] ?? []))->toDefinition();

            if (CustomTable::query()->whereKey($report->base)->value('app_id') !== $app->id) {
                $problems[] = __('app_design.reports.errors.other_app', ['title' => $title]);

                continue;
            }

            try {
                $this->runner->resolve($report, $user);
            } catch (InvalidReportException $e) {
                $problems[] = $title.': '.implode(' ', $e->errors);

                continue;
            }

            $definition['reports'][] = ['key' => (string) Str::uuid(), ...$this->parts->report((new Report)->forceFill([
                'name' => $title,
                'description' => filled($item['description'] ?? null) ? trim((string) $item['description']) : null,
                'is_shared' => true,
                'definition' => $report->toArray(),
            ]))];

            $menus[] = [
                'key' => (string) Str::uuid(),
                'path' => $group['path'].' › '.$title,
                'parent' => $group['path'],
                'label' => [app()->getLocale() => $title],
                'icon' => 'heroicon-o-chart-bar',
                'permission_name' => 'reports.view',
                'sort_order' => $sort += 10,
                'is_active' => true,
                'target' => ['type' => 'report', 'report' => $title],
            ];
        }

        $definition['menus'] = $menus;

        return ['definition' => $definition, 'problems' => array_values(array_unique($problems))];
    }

    public function allows(ChangeStep $step): bool
    {
        return $step->action === ChangeStep::CREATE && in_array($step->kind, ['report', 'menu'], true);
    }

    public function authorize(ChangePlan $plan, App $app, User $user): void {}

    public function summary(array $items): string
    {
        return trans_choice('app_design.lines.reports', count($items), ['count' => count($items)]);
    }
}
