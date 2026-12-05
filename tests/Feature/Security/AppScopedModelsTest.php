<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Security\AppBoundary\AppBoundaryTestCase;
use Tests\TestCase;

/**
 * Meta-Test zur Inventur tests/Fixtures/app-scoped-models.json (B-187 A1, ARCHITECTURE Nr. 60): Jedes Model mit app_id
 * steht darin, und jeder Eintrag der Etappe A1 hat Sicherheitsfälle über AppBoundaryTestCase (eigene App, fremde App,
 * ohne App; Liste, Ansehen, Anlegen, Ändern, Löschen, Direktaufruf, manipuliertes app_id). Ein neues Model mit App ohne
 * Eintrag lässt diesen Test fehlschlagen.
 */
class AppScopedModelsTest extends TestCase
{
    use RefreshDatabase;

    private const string INVENTORY = __DIR__.'/../../Fixtures/app-scoped-models.json';

    private const array STAGES = ['A1', 'B-107', 'A2', 'A4', 'person'];

    /** @return list<array<string, string>> */
    private function entries(): array
    {
        $inventory = json_decode((string) file_get_contents(self::INVENTORY), true, flags: JSON_THROW_ON_ERROR);
        $this->assertIsArray($inventory['entries'] ?? null);

        return $inventory['entries'];
    }

    public function test_every_model_with_an_app_column_is_listed(): void
    {
        $listed = array_column($this->entries(), 'model');
        $missing = [];

        foreach (glob(app_path('Models/*.php')) ?: [] as $file) {
            $class = 'App\\Models\\'.basename($file, '.php');

            if (! is_subclass_of($class, Model::class) || (new \ReflectionClass($class))->isAbstract()) {
                continue;
            }

            /** @var Model $model */
            $model = new $class;

            if (Schema::hasColumn($model->getTable(), 'app_id') && ! in_array($class, $listed, true)) {
                $missing[] = $class;
            }
        }

        $this->assertSame([], $missing, 'Model mit app_id ohne Eintrag in app-scoped-models.json (Nr. 60)');
    }

    public function test_every_entry_has_its_security_cases(): void
    {
        foreach ($this->entries() as $entry) {
            $label = $entry['model'].(isset($entry['variant']) ? " ({$entry['variant']})" : '');
            $this->assertTrue(class_exists($entry['model']), $label);
            $this->assertContains($entry['stage'] ?? null, self::STAGES, $label);
            $this->assertNotEmpty($entry['app_from'] ?? null, $label);

            match ($entry['stage']) {
                'A1' => $this->assertTrue(is_subclass_of($entry['test'] ?? '', AppBoundaryTestCase::class), "{$label}: Testklasse muss von AppBoundaryTestCase erben"),
                'B-107' => $this->assertTrue(str_contains($entry['test'] ?? '', '::') && method_exists(...explode('::', (string) $entry['test'], 2)), "{$label}: Test fehlt"),
                'person' => $this->assertNotEmpty($entry['reason'] ?? null, "{$label}: Grund fehlt"),
                default => $this->assertArrayHasKey('permission', $entry, $label),
            };
        }
    }
}
