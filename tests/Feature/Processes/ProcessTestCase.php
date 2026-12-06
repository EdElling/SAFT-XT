<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\Write\RecordWriter;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\ProcessApproval;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessService;
use App\Work\WorkService;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Gemeinsames der Prozess-Tests (B-142 P1a.2): Tabelle „rechnungen“ mit Mahnfeldern, ein Mahnlauf als Definition,
 * Freigabe, Start und Treiben der Arbeit bis zum nächsten Wartepunkt.
 */
abstract class ProcessTestCase extends DynamicDataTestCase
{
    /** @var array<string, int> Schlüssel der Rechnungen nach Nummer */
    protected array $invoices = [];

    /** Super-Admin des Tests (superAdmin() legt bei jedem Aufruf eine neue Person an). */
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->admin = $this->superAdmin();
        $this->actingAs($this->admin);

        $this->service()->createTable(['name' => 'rechnungen', 'label' => 'Rechnungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['options' => [['value' => 'offen', 'label' => ['de' => 'Noch offen', 'en' => 'Open']], ['value' => 'bezahlt']]]],
            ['name' => 'faellig_am', 'label' => 'Fällig am', 'type' => 'date'],
            ['name' => 'mahnstufe', 'label' => 'Mahnstufe', 'type' => 'integer'],
            ['name' => 'gebuehr', 'label' => 'Gebühr', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
            ['name' => 'gemahnt_am', 'label' => 'Gemahnt am', 'type' => 'date'],
        ]);

        $writer = app(RecordWriter::class);

        foreach ([
            ['R-1', 'offen', '2026-09-01', 0],
            ['R-2', 'offen', '2026-10-01', 2],
            ['R-3', 'bezahlt', '2026-09-01', 0],
            ['R-4', 'offen', '2026-11-30', 0],
            ['R-5', 'offen', '2026-08-01', 3],
        ] as [$nummer, $status, $faellig, $stufe]) {
            $this->invoices[$nummer] = (int) $writer->create($this->table(), ['nummer' => $nummer, 'status' => $status, 'faellig_am' => $faellig, 'mahnstufe' => $stufe, 'gebuehr' => '0'])->id;
        }
    }

    protected function table(): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName('rechnungen');
    }

    /**
     * Mahnlauf: offene Rechnungen unter Stufe 3, mehr als 30 Tage über dem Stichtag fällig; Stufe + 1, Gebühr, Datum,
     * bei der dritten Mahnung eine Mitteilung an die startende Person.
     *
     * @return array<string, mixed>
     */
    protected function dunning(array $overrides = []): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'run',
            'key' => 'mahnlauf',
            'trigger' => ['on' => 'manual'],
            'params' => [
                ['name' => 'stichtag', 'type' => 'date', 'default' => 'today()'],
                ['name' => 'gebuehr', 'type' => 'number', 'default' => '5'],
            ],
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'record.update', 'table' => 'rechnungen'],
                ['command' => 'notify'],
            ],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'order' => ['faellig_am'],
                    'where' => "status = 'offen' and mahnstufe < 3 and faellig_am < add_days(param(stichtag), -30)"],
                ['id' => 'vorschau', 'block' => 'preview', 'of' => '@treffer', 'show' => ['nummer', 'faellig_am']],
                ['id' => 'je_rechnung', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update',
                        'values' => ['mahnstufe' => 'mahnstufe + 1', 'gemahnt_am' => 'param(stichtag)', 'gebuehr' => 'gebuehr + param(gebuehr)']],
                    ['id' => 'dritte', 'block' => 'if', 'condition' => 'mahnstufe >= 2', 'then' => [
                        ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true],
                            'title' => ['de' => 'Rechnung {{nummer}}: dritte Mahnung', 'en' => 'Invoice {{nummer}}: third reminder']],
                    ]],
                ]],
            ],
            ...$overrides,
        ];
    }

    /** @param  array<string, mixed>  $document */
    protected function define(array $document, bool $approve = true): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->table()->app_id,
            'key' => (string) $document['key'],
            'kind' => 'run',
            'name' => ['de' => 'Mahnlauf', 'en' => 'Dunning run'],
        ]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $document]);

        if ($approve) {
            app(ProcessApproval::class)->approve($version, $this->admin);
        }

        return $definition->refresh();
    }

    /** @param  array<string, mixed>  $params */
    protected function start(ProcessDefinition $definition, array $params = ['stichtag' => '2026-12-06'], ?User $user = null): ProcessInstance
    {
        $user ??= $this->admin;
        $this->actingAs($user);

        return $this->drive(app(ProcessService::class)->start($definition, $params, $user));
    }

    /** Arbeit der Instanz bis zum Wartepunkt bzw. Ende treiben. */
    protected function drive(ProcessInstance $instance): ProcessInstance
    {
        app(WorkService::class)->drive(WorkItem::query()->findOrFail($instance->refresh()->work_item_id));

        return $instance->refresh();
    }

    /** @param  list<int>  $deselected */
    protected function confirm(ProcessInstance $instance, array $deselected = [], ?User $user = null): ProcessInstance
    {
        return $this->drive(app(ProcessService::class)->confirm($instance, $deselected, $user ?? $this->admin));
    }

    protected function value(string $nummer, string $field): mixed
    {
        return DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->find($this->invoices[$nummer])?->getAttribute($field);
    }

    /** Person mit Rolle in der App der Rechnungen und den genannten Rechten. */
    protected function person(array $permissions, string $role = 'Buchhaltung'): User
    {
        $role = Role::query()->create(['name' => $role, 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $role->givePermissionTo($permissions);

        return User::factory()->create()->assignRole($role);
    }

    /** @return list<string> */
    protected static function dataRights(string ...$actions): array
    {
        return array_map(static fn (string $action): string => DataPermissions::name('rechnungen', $action), $actions);
    }

    protected static function manage(): string
    {
        return ProcessPermissions::MANAGE;
    }
}
