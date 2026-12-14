<?php

declare(strict_types=1);

namespace App\Commands\Menus;

use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\UndoMode;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Menus\Schemas\MenuForm;
use App\Models\CustomTable;
use App\Models\Menu;
use App\Models\Report;
use App\Navigation\MenuSort;
use App\Navigation\SystemMenus;

/**
 * `menu.create` (B-142 P4.4, Nr. 94): einen Menüeintrag der App anlegen, auf eine Auswertung (`report`), eine Tabelle
 * (`table`, Datenansicht) oder als Gruppe (ohne Ziel). Ohne `parent` kommt er in die Gruppe „Auswertungen“ der App.
 * Die Rücknahme löscht ihn, solange er unverändert ist (Frage 13).
 *
 * Wirkung für die Freigabe: `menu.create` ohne Ziel (Recht *Menüs: anlegen* der App).
 */
final readonly class MenuCreate extends MenuStructureCommand
{
    public const string KEY = 'menu.create';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('commands.menu.create.label');
    }

    public function describe(array $input): string
    {
        return __('commands.menu.create.describe', ['menu' => self::shown($input['label'])]);
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['label'], 'additionalProperties' => false,
            'properties' => [
                'label' => ['type' => ['string', 'object'], 'description' => 'Bezeichnung als Text oder je Sprache'],
                'parent' => ['type' => 'string', 'minLength' => 1, 'description' => 'Schlüssel einer Gruppe der App; ohne Angabe die Gruppe „Auswertungen“'],
                'report' => ['type' => 'string', 'minLength' => 1, 'description' => 'Schlüssel einer Auswertung der App'],
                'table' => ['type' => 'string', 'minLength' => 1, 'description' => 'technischer Name einer Tabelle der App'],
                'icon' => ['type' => 'string', 'maxLength' => 100],
                'position' => ['type' => 'integer', 'minimum' => 1, 'description' => '1 = zuerst; ohne Angabe ans Ende'],
            ],
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['menu', 'label'], 'additionalProperties' => false,
            'properties' => [
                'menu' => ['type' => ['string', 'null'], 'x-data-level' => 0, 'description' => 'Schlüssel des neuen Eintrags; im Probelauf null'],
                'label' => ['type' => 'string', 'x-data-level' => 0],
            ],
        ];
    }

    public function undo(): UndoMode
    {
        return UndoMode::Remove;
    }

    public function authorize(array $input, CommandContext $context): void
    {
        $this->authorizeFor('create', null, $context);
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $label = self::labelText($input['label']);

        if ($label === null) {
            throw new BusinessRuleException(__('commands.errors.menu_label'), 'commands.menu_label');
        }

        $parent = isset($input['parent']) ? $this->group((string) $input['parent'], $context) : $this->reportsGroup($context);
        $this->assertDepth($parent);
        $data = MenuForm::normalize([...$this->target($input, $context), 'label' => $label, 'icon' => $input['icon'] ?? null, 'is_active' => true]);
        $output = ['menu' => null, 'label' => self::shown($label)];

        if ($context->trial) {
            return new CommandResult($output);
        }

        $menu = new Menu;
        $menu->fill($data);
        $menu->parent_id = $parent->id;
        MenuSort::place($menu, isset($input['position']) ? (int) $input['position'] : null);
        $menu->save();

        return new CommandResult([...$output, 'menu' => $menu->uuid]);
    }

    /**
     * Ziel für MenuForm::normalize(): Auswertung, Datenansicht oder Gruppe.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException
     */
    private function target(array $input, CommandContext $context): array
    {
        if (isset($input['report'], $input['table'])) {
            throw new BusinessRuleException(__('commands.errors.menu_target'), 'commands.menu_target');
        }

        if (isset($input['report'])) {
            $report = Report::query()->keyed((string) $input['report'])->where('app_id', $context->appId)->first()
                ?? throw new BusinessRuleException(__('commands.errors.unknown_report_key', ['report' => (string) $input['report']]), 'commands.unknown_report');

            return ['type' => MenuForm::TYPE_REPORT, 'report' => $report->id];
        }

        if (isset($input['table'])) {
            $table = CustomTable::query()->where('name', (string) $input['table'])->where('app_id', $context->appId)->where('is_active', true)->first()
                ?? throw new BusinessRuleException(__('commands.errors.foreign_table', ['table' => (string) $input['table']]), 'commands.foreign_table');

            return ['type' => MenuForm::TYPE_DATA, 'data_table' => $table->name, 'data_columns' => []];
        }

        return ['type' => MenuForm::TYPE_GROUP];
    }

    /** @throws BusinessRuleException mit Code commands.menu_parent */
    private function reportsGroup(CommandContext $context): Menu
    {
        $group = Menu::query()->where('app_id', $context->appId)->where('system_key', SystemMenus::REPORTS)->orderBy('id')->first();

        return $group ?? throw new BusinessRuleException(__('commands.errors.menu_no_reports_group'), 'commands.menu_parent');
    }
}
