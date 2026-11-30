<?php

declare(strict_types=1);

namespace Tests\Feature\Plugins;

use App\DynamicData\Write\RecordWriter;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use App\Plugins\Api\Events\RecordSaved;
use App\Plugins\Api\RecordListener;
use App\Plugins\Api\Saft;
use App\Plugins\PluginListenerScope;
use App\Plugins\PluginRegistry;
use App\Plugins\SaftPlugin;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\RestrictsRows;
use Tests\Feature\DynamicData\DynamicDataTestCase;
use Tests\Support\CoversReadSite;

/**
 * Plugin-API 1.13 (B-020 Z2c-h/Z2c-i, ARCHITECTURE Nr. 37, ROW_ACCESS.md §7): query(), find() und das Auflösen einer ID
 * (update) lesen mit den Zeilenrechten der angemeldeten Person, nach withoutAuthorization() alle Datensätze. Liest ein
 * Listener gefiltert auf eine für die Person eingeschränkte Tabelle, steht genau ein Hinweis je Plugin und Tabelle im
 * Systemprotokoll – nicht mit withoutAuthorization(), nicht ohne Einschränkung.
 */
#[CoversReadSite('app/Plugins/Api/DataTable.php')]
class PluginRowAccessTest extends DynamicDataTestCase
{
    use RestrictsRows;

    private CustomTable $kunden;

    /** @var array<string, DynamicRecord> */
    private array $kunde = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->kunden = $this->service()->createTable(['name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string', 'is_required' => true],
            ['name' => 'region', 'label' => 'Region', 'type' => 'select', 'options' => ['options' => [['value' => 'ost'], ['value' => 'west']]]],
            ['name' => 'bemerkung', 'label' => 'Bemerkung', 'type' => 'string'],
        ]);
        $this->service()->createTable(['name' => 'notizen', 'label' => 'Notizen'], [
            ['name' => 'text', 'label' => 'Text', 'type' => 'string', 'is_required' => true],
        ]);

        foreach (['Ost AG' => 'ost', 'West AG' => 'west'] as $firma => $region) {
            $this->kunde[$firma] = app(RecordWriter::class)->create($this->kunden, ['firma' => $firma, 'region' => $region]);
        }
    }

    private function ost(): User
    {
        return $this->actingAsRestricted($this->restrictedRole('Ost', ['kunden' => "region = 'ost'"], ['kunden' => ['view', 'update'], 'notizen' => ['view', 'create']]));
    }

    /** Plugin mit einem Listener auf gespeicherte Kunden. */
    private function plugin(string $id, Closure $handler): SaftPlugin
    {
        $plugin = new class($id, $handler) extends SaftPlugin
        {
            public function __construct(private readonly string $pluginId, private readonly Closure $handler) {}

            public function id(): string
            {
                return $this->pluginId;
            }

            public function label(): string
            {
                return 'Test';
            }

            public function recordListeners(): array
            {
                return [new RecordListener('kunden', RecordSaved::class, $this->handler)];
            }
        };
        app(PluginRegistry::class)->add($plugin);
        app(PluginRegistry::class)->listen($plugin);

        return $plugin;
    }

    public function test_query_find_and_update_follow_the_row_access_of_the_person(): void
    {
        $this->ost();
        $table = Saft::table('kunden');
        $west = $this->kunde['West AG']->id;

        $this->assertSame(['Ost AG'], $table->query()->pluck('firma')->all());
        $this->assertNull($table->find($west));
        $this->assertSame('Ost AG', $table->find($this->kunde['Ost AG']->id)?->firma);

        try {
            $table->update($west, ['bemerkung' => 'x']);
            $this->fail('Ein nicht sichtbarer Datensatz lässt sich über die ID nicht ändern.');
        } catch (ModelNotFoundException) {
        }

        $system = $table->withoutAuthorization();
        $this->assertSame(['Ost AG', 'West AG'], $system->query()->orderBy('id')->pluck('firma')->all());
        $this->assertSame('West AG', $system->find($west)?->firma);
        $this->assertSame('geprüft', $system->update($west, ['bemerkung' => 'geprüft'])->bemerkung);
        $this->assertSame(['Ost AG'], $table->query()->pluck('firma')->all(), 'Die Kopie ändert das Original nicht.');
    }

    public function test_a_listener_reading_a_restricted_table_is_noticed_once_per_plugin_and_table(): void
    {
        Log::spy();
        $this->ost();
        $seen = [];
        $this->plugin('test-zaehler', static function () use (&$seen): void {
            $seen[] = Saft::table('kunden')->query()->count();
            Saft::table('kunden')->query()->count();
            Saft::table('notizen')->query()->count();
        });

        $table = Saft::table('kunden');
        $table->update($this->kunde['Ost AG']->id, ['bemerkung' => 'eins']);
        $table->update($this->kunde['Ost AG']->id, ['bemerkung' => 'zwei']);

        $this->assertSame([1, 1], $seen, 'Der Listener liest gefiltert.');
        Log::shouldHaveReceived('notice')->once()->with('row_access.listener_filtered', ['plugin' => 'test-zaehler', 'table' => 'kunden']);
        Log::shouldNotHaveReceived('notice', ['row_access.listener_filtered', ['plugin' => 'test-zaehler', 'table' => 'notizen']]);
        $this->assertNull(app(PluginListenerScope::class)->current(), 'Nach dem Listener ist der Stapel leer.');
    }

    public function test_no_notice_without_authorization_or_without_restriction(): void
    {
        Log::spy();
        $this->ost();
        $this->plugin('test-system', static function (): void {
            Saft::table('kunden')->withoutAuthorization()->query()->count();
        });
        Saft::table('kunden')->update($this->kunde['Ost AG']->id, ['bemerkung' => 'eins']);

        $this->actingAs($this->superAdmin());
        $this->plugin('test-admin', static function (): void {
            Saft::table('kunden')->query()->count();
        });
        Saft::table('kunden')->update($this->kunde['West AG']->id, ['bemerkung' => 'zwei']);

        Log::shouldNotHaveReceived('notice');
    }
}
