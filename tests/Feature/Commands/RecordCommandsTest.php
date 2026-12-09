<?php

declare(strict_types=1);

namespace Tests\Feature\Commands;

use App\Commands\CardKind;
use App\Commands\CommandExecutor;
use App\Commands\CommandInputException;
use App\Commands\CommandResult;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Plugins\Api\Saft;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;
use Tests\Feature\DynamicData\DynamicDataTestCase;
use Tests\Support\CoversReadSite;

/**
 * Lesende Befehle record.search, record.get, record.count und record.statistics (B-142 P1a.1, ARCHITECTURE Nr. 47,
 * 52, 53): auf der Auswahl im Namen der Person, mit ihren Tabellen- und Zeilenrechten, „höchstens n“ über
 * APP_DATA_BULK_MAX, Karten mit Sprunglink und Saft::command().
 */
#[CoversReadSite('app/Commands/Records/RecordCommand.php')]
class RecordCommandsTest extends DynamicDataTestCase
{
    /** @var array<string, int> Schlüssel der Bestellungen nach Nummer */
    private array $orders = [];

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->actingAs($this->superAdmin());

        $this->service()->createTable(['name' => 'bestellungen', 'label' => 'Bestellungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['options' => [['value' => 'offen'], ['value' => 'bezahlt'], ['value' => 'storniert']]]],
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'decimal', 'options' => ['precision' => 12, 'scale' => 2]],
            ['name' => 'datum', 'label' => 'Datum', 'type' => 'date'],
        ]);

        $writer = app(RecordWriter::class);

        foreach ([['B-1', 'offen', '100.00', '2026-01-10'], ['B-2', 'offen', '50.00', '2026-02-10'], ['B-3', 'bezahlt', '20.00', null], ['B-4', 'bezahlt', '5.00', '2026-03-01']] as [$nummer, $status, $betrag, $datum]) {
            $this->orders[$nummer] = (int) $writer->create($this->table(), ['nummer' => $nummer, 'status' => $status, 'betrag' => $betrag, 'datum' => $datum])->id;
        }
    }

    private function table(): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName('bestellungen');
    }

    /** @param  array<string, mixed>  $input */
    private function execute(string $key, array $input): CommandResult
    {
        return app(CommandExecutor::class)->run($key, ['table' => 'bestellungen', ...$input]);
    }

    /** Person mit Leserecht auf Bestellungen; mit Einschränkung *sehen*, wenn angegeben. */
    private function person(?string $restriction = null, bool $view = true): User
    {
        $role = Role::query()->create(['name' => 'Vertrieb', 'guard_name' => 'web']);

        if ($view) {
            $role->givePermissionTo(DataPermissions::name('bestellungen', 'view'));
        }

        if ($restriction !== null) {
            RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $this->table()->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile($restriction, $this->table())]);
        }

        $user = User::factory()->create()->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    private function code(callable $call): string
    {
        try {
            $call();
        } catch (BusinessRuleException $e) {
            return $e->errorCode;
        }

        $this->fail('Kein fachlicher Fehler');
    }

    public function test_count_follows_the_selection_and_the_row_access_of_the_person(): void
    {
        $this->assertSame(['table' => 'bestellungen', 'reads' => [], 'count' => 4, 'at_most' => 4, 'exact' => true, 'class' => 'translatable', 'notes' => []], $this->execute('record.count', [])->output);
        $this->assertSame(2, $this->execute('record.count', ['where' => "status = 'offen'"])->output['count']);

        $this->person("status = 'bezahlt'");

        $this->assertSame(2, $this->execute('record.count', [])->output['count']);
        $this->assertSame(0, $this->execute('record.count', ['where' => "status = 'offen'"])->output['count']);
    }

    public function test_count_with_a_post_filter_is_at_most_above_the_bulk_limit_and_exact_without_limit(): void
    {
        $where = "status = 'offen' and betrag * 2 > 150";

        config(['dynamic_data.bulk_max' => 1]);
        $output = $this->execute('record.count', ['where' => $where])->output;

        $this->assertSame([null, 2, false, 'mixed'], [$output['count'], $output['at_most'], $output['exact'], $output['class']]);
        $this->assertSame('betrag * 2 > 150', $output['notes'][0]['term']);

        config(['dynamic_data.bulk_max' => 0]);
        $output = $this->execute('record.count', ['where' => $where])->output;

        $this->assertSame([1, 1, true], [$output['count'], $output['at_most'], $output['exact']]);
    }

    public function test_search_sorts_limits_and_picks_fields(): void
    {
        $output = $this->execute('record.search', ['sort' => [['field' => 'betrag', 'direction' => 'desc']], 'limit' => 2, 'fields' => ['nummer', 'datum']])->output;

        $this->assertSame([2, 4, 4], [$output['count'], $output['total'], $output['at_most']]);
        $this->assertSame([
            ['id' => $this->orders['B-1'], 'nummer' => 'B-1', 'datum' => '2026-01-10'],
            ['id' => $this->orders['B-2'], 'nummer' => 'B-2', 'datum' => '2026-02-10'],
        ], $output['rows']);

        $this->assertSame(['B-1'], array_column($this->execute('record.search', ['where' => "status = 'offen' and betrag * 2 > 150"])->output['rows'], 'nummer'));

        $this->person("status = 'bezahlt'");
        $this->assertSame(['B-3', 'B-4'], array_column($this->execute('record.search', [])->output['rows'], 'nummer'));
    }

    public function test_search_with_a_post_filter_above_the_bulk_limit_has_no_total(): void
    {
        config(['dynamic_data.bulk_max' => 1]);
        $output = $this->execute('record.search', ['where' => 'betrag * 2 > 30'])->output;

        $this->assertSame([1, null, 4], [$output['count'], $output['total'], $output['at_most']]);
    }

    public function test_get_returns_only_visible_records(): void
    {
        $result = $this->execute('record.get', ['id' => $this->orders['B-1'], 'fields' => ['nummer', 'betrag']]);

        $this->assertSame(['found' => true, 'record' => ['id' => $this->orders['B-1'], 'nummer' => 'B-1', 'betrag' => '100.00']], $result->output);
        $this->assertSame(CardKind::Record, $result->card?->kind);
        $this->assertStringContainsString('sel=', (string) $result->card->url());
        $this->assertSame(['found' => false, 'record' => null], $this->execute('record.get', ['id' => 'kein-schluessel'])->output);

        $this->person("status = 'bezahlt'");

        $this->assertSame(['found' => false, 'record' => null], $this->execute('record.get', ['id' => $this->orders['B-1']])->output);
        $this->assertTrue($this->execute('record.get', ['id' => (string) $this->orders['B-3']])->output['found']);
    }

    public function test_statistics_per_field(): void
    {
        $output = $this->execute('record.statistics', ['fields' => ['status', 'betrag', 'datum']])->output;

        $this->assertSame(4, $output['count']);
        $this->assertSame(['filled' => 4, 'distinct' => 2, 'distribution' => ['offen' => 2, 'bezahlt' => 2, 'storniert' => 0]], $output['fields']['status']);
        $this->assertSame(['filled' => 4, 'distinct' => 4, 'min' => 5.0, 'max' => 100.0, 'sum' => 175.0, 'avg' => 43.75], $output['fields']['betrag']);
        $this->assertSame(['filled' => 3, 'distinct' => 3, 'min' => '2026-01-10', 'max' => '2026-03-01'], $output['fields']['datum']);

        $this->person("status = 'offen'");
        $this->assertSame(['offen' => 2, 'bezahlt' => 0, 'storniert' => 0], $this->execute('record.statistics', ['fields' => ['status']])->output['fields']['status']['distribution']);
    }

    public function test_statistics_sum_and_average_follow_the_selection_and_the_row_access_of_the_person(): void
    {
        $result = $this->execute('record.statistics', ['fields' => ['betrag'], 'where' => "status = 'offen'"]);

        $this->assertSame(['filled' => 2, 'distinct' => 2, 'min' => 50.0, 'max' => 100.0, 'sum' => 150.0, 'avg' => 75.0], $result->output['fields']['betrag']);
        $this->assertSame(['selection' => ['table' => 'bestellungen', 'where' => "status = 'offen'"]], $result->card?->reference, 'Karte mit Sprunglink');

        $this->person("status = 'bezahlt'");

        $this->assertSame(['sum' => 25.0, 'avg' => 12.5], array_intersect_key($this->execute('record.statistics', ['fields' => ['betrag']])->output['fields']['betrag'], ['sum' => 1, 'avg' => 1]));
        $this->assertSame(['sum' => 0.0, 'avg' => null], array_intersect_key($this->execute('record.statistics', ['fields' => ['betrag'], 'where' => "status = 'offen'"])->output['fields']['betrag'], ['sum' => 1, 'avg' => 1]), 'nichts sichtbar');
    }

    public function test_statistics_need_a_translatable_selection(): void
    {
        $this->assertSame('commands.selection_not_translatable', $this->code(fn () => $this->execute('record.statistics', ['fields' => ['betrag'], 'where' => 'betrag * 2 > 30'])));
    }

    public function test_the_executor_checks_command_input_rights_and_selection(): void
    {
        $this->assertSame('commands.invalid_input', $this->code(fn () => $this->execute('record.search', ['limit' => 1000])));
        $this->assertSame('commands.unknown_field', $this->code(fn () => $this->execute('record.search', ['sort' => [['field' => 'gibts_nicht']]])));
        $this->assertSame('commands.invalid_selection', $this->code(fn () => $this->execute('record.count', ['where' => 'gibts_nicht = 1'])));
        $this->assertSame('commands.unknown_table', $this->code(fn () => app(CommandExecutor::class)->run('record.count', ['table' => 'gibts_nicht'])));

        try {
            $this->execute('record.count', ['limit' => 5]);
            $this->fail('Unbekannte Angabe angenommen');
        } catch (CommandInputException $e) {
            $this->assertSame(['$.limit: unbekannte Angabe'], $e->errors);
        }

        $this->person(view: false);
        $this->expectException(AuthorizationException::class);
        $this->execute('record.count', []);
    }

    public function test_an_unknown_command_is_an_error(): void
    {
        $this->expectException(InvalidArgumentException::class);
        app(CommandExecutor::class)->run('record.explode', []);
    }

    public function test_the_hits_card_links_only_translatable_selections(): void
    {
        $card = $this->execute('record.count', ['where' => "status = 'offen'"])->card;

        $this->assertSame(CardKind::Hits, $card?->kind);
        $this->assertSame('Treffer in „Bestellungen“', $card->title);
        $this->assertStringContainsString('where='.rawurlencode("status = 'offen'"), (string) $card->url());
        $this->assertNull($this->execute('record.count', ['where' => 'betrag * 2 > 30'])->card?->url());
    }

    public function test_plugins_run_commands_as_the_person(): void
    {
        $this->person("status = 'offen'");

        $this->assertSame(2, Saft::command('record.count', ['table' => 'bestellungen'])['count']);
        $this->assertSame(['B-1', 'B-2'], array_column(Saft::command('record.search', ['table' => 'bestellungen', 'fields' => ['nummer']])['rows'], 'nummer'));
    }
}
