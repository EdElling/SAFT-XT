<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\DynamicData\DataMenu;
use App\Filament\Pages\DataModelPage;
use App\Models\Menu;
use App\Services\DynamicSchemaService;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\CreatesOrderData;
use Tests\DuskTestCase;

/** Seite „Datenmodell“ im echten Browser (Bereich DMO). */
class DataModelTest extends DuskTestCase
{
    use CreatesOrderData;

    private const string ADMIN = 'admin@example.com';

    private const string CANVAS = '[data-data-model-canvas]';

    private function canvasText(Browser $browser): string
    {
        return (string) $browser->script("return document.querySelector('".self::CANVAS."').textContent;")[0];
    }

    /** DMO-01 */
    public function test_menu_entry_draws_the_group_and_switches_fields_without_reload(): void
    {
        $this->superAdmin();
        $this->createOrderData();

        // Lieferanten liegen in einer anderen Gruppe und erscheinen als Randknoten.
        $schema = app(DynamicSchemaService::class);
        $suppliers = $schema->createTable(['name' => 'lieferanten', 'label' => 'Lieferanten "Nord"'], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string', 'is_required' => true],
        ]);
        $schema->addField($this->bestellungen->fresh(), ['name' => 'lieferant_id', 'label' => 'Lieferant', 'type' => 'relation', 'options' => ['table' => 'lieferanten', 'display_field' => 'firma']]);
        $master = Menu::create(['label' => 'Stammdaten', 'sort_order' => 80]);
        app(DataMenu::class)->create($suppliers, $master->id);

        $group = Menu::query()->where('route', DataMenu::ROUTE)->where('route_parameters->table', 'kunden')->value('parent_id');
        Menu::create(['label' => 'Datenmodell', 'parent_id' => $group, 'route' => DataModelPage::ROUTE, 'icon' => 'heroicon-o-share', 'sort_order' => 999]);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin')->waitForText('Datenmodell', 15);
            $browser->clickLink('Datenmodell')
                ->waitFor(self::CANVAS.' svg', 30)
                ->assertSee('Datenmodell: Daten')
                ->assertDontSee('konnte nicht');

            $text = $this->canvasText($browser);

            foreach (['Kunden', 'Bestellungen', 'Positionen', 'Lieferanten "Nord"'] as $label) {
                $this->assertStringContainsString($label, $text);
            }

            $this->assertStringNotContainsString('firma', $text, 'Kompakt: nur Tabellennamen.');
            $browser->screenshot('data-model-compact');

            // Umschalten ohne Neuladen; die Wahl bleibt beim nächsten Aufruf erhalten.
            $browser->check('[data-data-model-toggle]')
                ->waitUsing(15, 100, fn (): bool => $browser->attribute(self::CANVAS, 'data-fields') === '1');
            $this->assertStringContainsString('firma', $this->canvasText($browser));
            $this->assertStringContainsString('Firma *', $this->canvasText($browser));
            $browser->screenshot('data-model-fields');

            $browser->refresh()->waitFor(self::CANVAS.' svg', 30)
                ->waitUsing(15, 100, fn (): bool => $browser->attribute(self::CANVAS, 'data-fields') === '1')
                ->uncheck('[data-data-model-toggle]')
                ->waitUsing(15, 100, fn (): bool => $browser->attribute(self::CANVAS, 'data-fields') === '0');
            $this->assertStringNotContainsString('firma', $this->canvasText($browser));
        });
    }

    /** DMO-09 */
    public function test_zoom_buttons_wheel_and_fit_change_the_size_and_are_remembered(): void
    {
        $this->superAdmin();
        $this->createOrderData();

        $group = Menu::query()->where('route', DataMenu::ROUTE)->where('route_parameters->table', 'kunden')->value('parent_id');
        Menu::create(['label' => 'Datenmodell', 'parent_id' => $group, 'route' => DataModelPage::ROUTE, 'icon' => 'heroicon-o-share', 'sort_order' => 999]);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin')->waitForText('Datenmodell', 15);
            $browser->clickLink('Datenmodell')->waitFor(self::CANVAS.' svg', 30);
            $browser->script("localStorage.removeItem('saft.data-model.fields.zoom')");
            $browser->refresh()->waitFor(self::CANVAS.' svg', 30)->assertSeeIn('[data-data-model-zoom-reset]', '100 %');
            $width = fn (): int => (int) $browser->attribute(self::CANVAS.' svg', 'width');
            $base = $width();

            $browser->click('button[data-data-model-zoom-in]')->assertSeeIn('[data-data-model-zoom-reset]', '125 %');
            $this->assertSame((int) round($base * 1.25), $width());

            // Strg + Mausrad über dem Diagramm zoomt das Diagramm, nicht die Seite.
            $browser->script("document.querySelector('".self::CANVAS."').dispatchEvent(new WheelEvent('wheel', { deltaY: 100, ctrlKey: true, clientX: 400, clientY: 300, bubbles: true, cancelable: true }))");
            $browser->assertSeeIn('[data-data-model-zoom-reset]', '114 %');

            $browser->click('[data-data-model-zoom-reset]')->assertSeeIn('[data-data-model-zoom-reset]', '100 %');
            $this->assertSame($base, $width());

            // Die Zoomstufe gilt je Ansicht und bleibt nach dem Neuladen.
            $browser->click('button[data-data-model-zoom-out]')->assertSeeIn('[data-data-model-zoom-reset]', '80 %')
                ->refresh()->waitFor(self::CANVAS.' svg', 30)
                ->assertSeeIn('[data-data-model-zoom-reset]', '80 %')
                ->check('[data-data-model-toggle]')
                ->waitUsing(15, 100, fn (): bool => $browser->attribute(self::CANVAS, 'data-fields') === '1')
                ->assertSeeIn('[data-data-model-zoom-reset]', '100 %');

            // Einpassen: das ganze Diagramm passt in die Fläche.
            $browser->click('button[data-data-model-zoom-fit]')->pause(300);
            $fits = $browser->script("const c = document.querySelector('".self::CANVAS."'); return c.scrollWidth <= c.clientWidth + 1;")[0];
            $this->assertTrue((bool) $fits);
        });
    }
}
