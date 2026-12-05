<?php

declare(strict_types=1);

namespace Tests\Feature\Security\AppBoundary;

use App\Models\App;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\AssertionFailedError;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Sicherheitsfälle der App-Grenze (B-187 A1, ARCHITECTURE Nr. 60, APP_ADMIN.md §5): je Objektart mit App eine
 * Unterklasse, eingetragen in tests/Fixtures/app-scoped-models.json (AppScopedModelsTest verlangt sie). Die Fälle stehen
 * hier fest, die Unterklasse liefert nur, wie ein Objekt entsteht und gespeichert wird:
 *
 * - Liste: eine Rolle der App „Eigene“ sieht nur Objekte dieser App, ein Profil alle (auch ohne App);
 * - Ansehen, Ändern, Löschen (Policy) und Direktaufruf (fremd und ohne App: 404);
 * - Anlegen in der eigenen App, nicht in einer fremden oder ohne App (manipuliertes app_id im Formular);
 * - Ändern: ein manipuliertes app_id bzw. eine abgeleitete fremde App bringt das Objekt nicht in eine fremde App;
 * - eine Rolle einer inaktiven App gibt kein Recht.
 */
abstract class AppBoundaryTestCase extends DynamicDataTestCase
{
    protected App $own;

    protected App $foreign;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->own = App::query()->create(['name' => ['de' => 'Eigene'], 'prefix' => 'eig', 'sort_order' => 10, 'is_active' => true]);
        $this->foreign = App::query()->create(['name' => ['de' => 'Fremde'], 'prefix' => 'fre', 'sort_order' => 11, 'is_active' => true]);
    }

    /** Präfix der Rechte, z. B. „menus“. */
    abstract protected function permissionPrefix(): string;

    /** Objekt in der App (null: ohne App). */
    abstract protected function makeRecord(?App $app): Model;

    /** Abfrage der Liste, wie sie die angemeldete Person sieht. */
    abstract protected function listQuery(): Builder;

    /** Adresse der Liste. */
    abstract protected function listUrl(): string;

    /** Adresse eines Objekts (Bearbeiten bzw. Ansehen). */
    abstract protected function recordUrl(Model $record): string;

    /** Anlegen über denselben Weg wie das Formular, mit diesem app_id (Fehler werden hier nicht geprüft). */
    abstract protected function storeInApp(?App $app): void;

    /** Versuch, ein Objekt der eigenen App über das Formular in die fremde App zu bringen. */
    abstract protected function moveToApp(Model $record, App $target): void;

    /**
     * Versuch über die Oberfläche; eine verborgene oder verweigerte Aktion (Filament meldet sie als fehlgeschlagene
     * Annahme, der Server mit 403/404) zählt als abgelehnt – geprüft wird danach der Zustand.
     */
    protected function tryThroughUi(\Closure $action): void
    {
        try {
            $action();
        } catch (AssertionFailedError|HttpExceptionInterface) {
            // abgelehnt
        }
    }

    /** Gibt es die Objektart auch ohne App (Systemmenüs, System-Aufgaben, Arbeiten)? Tabellen gehören immer zu einer. */
    protected function existsWithoutApp(): bool
    {
        return true;
    }

    /**
     * Objekte in eigener App, fremder App und (falls es sie gibt) ohne App.
     *
     * @return list<Model>
     */
    private function records(): array
    {
        return array_values(array_filter([
            $this->makeRecord($this->own),
            $this->makeRecord($this->foreign),
            $this->existsWithoutApp() ? $this->makeRecord(null) : null,
        ]));
    }

    /** App, an der das Recht für das Objekt endet (abhängige Objekte: die ihres Elternobjekts). */
    protected function appIdOf(Model $record): ?int
    {
        $record->refresh();
        $appId = $record->getAttribute('app_id');

        return $appId === null ? null : (int) $appId;
    }

    /** Wie viele Objekte die App hat (für Anlegen). */
    abstract protected function countIn(?App $app): int;

    /** Abilities der Policy an einem Datensatz. */
    protected function abilities(): array
    {
        return ['view', 'update', 'delete'];
    }

    /** Prüfweg der Oberfläche für eine Ability am Datensatz (Vorgabe: Policy). */
    protected function allows(User $user, string $ability, Model $record): bool
    {
        return $user->can($ability, $record);
    }

    /** Rechte der Rolle (Vorgabe: alle des Präfixes). */
    protected function permissions(): array
    {
        return Permission::query()->where('name', 'like', $this->permissionPrefix().'.%')->pluck('name')->all();
    }

    /** Systemrechte, die die Person zusätzlich über ein Profil hat (z. B. database_connections.view beim Anbinden). */
    protected function profilePermissions(): array
    {
        return [];
    }

    /** Person mit einer Rolle der App „Eigene“ (aktiv) und den Rechten des Präfixes. */
    protected function appAdmin(?App $app = null): User
    {
        $role = Role::query()->create(['name' => 'admin-'.uniqid(), 'guard_name' => 'web', 'app_id' => ($app ?? $this->own)->id]);
        $role->givePermissionTo($this->permissions());
        $user = User::factory()->create()->assignRole($role);

        if ($this->profilePermissions() !== []) {
            $profile = Role::query()->create(['name' => 'profil-'.uniqid(), 'guard_name' => 'web', 'app_id' => null]);
            $profile->givePermissionTo($this->profilePermissions());
            $user->assignRole($profile);
        }

        return $user->fresh() ?? $user;
    }

    /** Person mit denselben Rechten über ein Profil (zentrale Verwaltung). */
    protected function centralAdmin(): User
    {
        $profile = Role::query()->create(['name' => 'zentral-'.uniqid(), 'guard_name' => 'web', 'app_id' => null]);
        $profile->givePermissionTo([...$this->permissions(), ...$this->profilePermissions()]);

        return User::factory()->create()->assignRole($profile);
    }

    public function test_list_shows_only_objects_of_own_apps(): void
    {
        [$own, $foreign] = $records = $this->records();
        $none = $records[2] ?? null;

        $this->actingAs($this->appAdmin());
        $ids = $this->listQuery()->pluck($own->getQualifiedKeyName())->all();
        $this->assertContains($own->getKey(), $ids);
        $this->assertNotContains($foreign->getKey(), $ids, 'Objekt einer fremden App in der Liste');
        $this->assertNotContains($none?->getKey(), $ids, 'Objekt ohne App in der Liste einer Rolle mit App');
        $this->get($this->listUrl())->assertOk();

        $this->actingAs($this->centralAdmin());
        $keys = array_map(static fn (Model $record): mixed => $record->getKey(), $records);
        $this->assertEqualsCanonicalizing($keys, array_values(array_intersect($keys, $this->listQuery()->pluck($own->getQualifiedKeyName())->all())),
            'Ein Profil sieht alle Apps und Objekte ohne App.');
    }

    public function test_direct_url_of_a_foreign_object_is_not_found(): void
    {
        [$own, $foreign] = $records = $this->records();
        $none = $records[2] ?? null;

        $this->actingAs($this->appAdmin());
        $this->get($this->recordUrl($own))->assertOk();
        $this->get($this->recordUrl($foreign))->assertNotFound();
        if ($none !== null) {
            $this->get($this->recordUrl($none))->assertNotFound();
        }

        $this->actingAs($this->centralAdmin());
        $this->get($this->recordUrl($foreign))->assertOk();
    }

    public function test_policy_ends_at_the_app(): void
    {
        [$own, $foreign] = $records = $this->records();
        $none = $records[2] ?? null;
        $admin = $this->appAdmin();
        $central = $this->centralAdmin();

        foreach ($this->abilities() as $ability) {
            $this->assertTrue($this->allows($admin, $ability, $own), "{$ability}: eigene App");
            $this->assertFalse($this->allows($admin, $ability, $foreign), "{$ability}: fremde App");
            $this->assertTrue($this->allows($central, $ability, $foreign), "{$ability}: Profil in fremder App");

            if ($none !== null) {
                $this->assertFalse($this->allows($admin, $ability, $none), "{$ability}: ohne App nur über ein Profil");
                $this->assertTrue($this->allows($central, $ability, $none), "{$ability}: Profil ohne App");
            }
        }
    }

    public function test_create_only_in_own_app(): void
    {
        $this->actingAs($this->appAdmin());

        $this->storeInApp($this->foreign);
        $this->assertSame(0, $this->countIn($this->foreign), 'Manipuliertes app_id: angelegt in fremder App');
        $before = $this->countIn(null);
        $this->storeInApp(null);
        $this->assertSame($before, $this->countIn(null), 'Angelegt ohne App ohne Profil');

        $this->storeInApp($this->own);
        $this->assertSame(1, $this->countIn($this->own), 'Anlegen in der eigenen App');
    }

    public function test_update_cannot_move_an_object_into_a_foreign_app(): void
    {
        $own = $this->makeRecord($this->own);
        $this->actingAs($this->appAdmin());

        $this->moveToApp($own, $this->foreign);

        $this->assertSame($this->own->id, $this->appIdOf($own));
    }

    public function test_role_of_an_inactive_app_grants_nothing(): void
    {
        $own = $this->makeRecord($this->own);
        $admin = $this->appAdmin();
        $this->own->update(['is_active' => false]);
        $admin = $admin->fresh() ?? $admin;

        foreach ($this->abilities() as $ability) {
            $this->assertFalse($this->allows($admin, $ability, $own), "{$ability}: Rolle einer inaktiven App");
        }
    }
}
