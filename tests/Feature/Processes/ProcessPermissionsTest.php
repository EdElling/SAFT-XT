<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Apps\PermissionScope;
use App\Apps\PermissionScopes;
use App\Models\App;
use App\Models\ProcessInstance;
use App\Models\Role;
use App\Models\User;
use Spatie\Permission\Models\Permission;

/**
 * Rechte der Läufe (B-142 P1a.2, PROCESSES.md Frage 7, ARCHITECTURE Nr. 60): verwalten und starten sind App-Rechte und
 * gelten nur in der App der Rolle; das Recht je Definition entsteht und verschwindet mit ihr.
 */
class ProcessPermissionsTest extends ProcessTestCase
{
    public function test_manage_and_start_only_in_the_app_of_the_role(): void
    {
        $definition = $this->define($this->dunning());
        $other = App::query()->create(['name' => ['de' => 'Fremd'], 'prefix' => 'fremd']);

        $manager = $this->person([self::manage()]);
        $starter = $this->person([$definition->runPermission()], 'Sekretariat');
        $foreign = User::factory()->create()->assignRole(
            Role::query()->create(['name' => 'Fremd', 'guard_name' => 'web', 'app_id' => $other->id])->givePermissionTo([self::manage(), $definition->runPermission()]),
        );

        $this->assertSame([true, true, true], [$manager->can('update', $definition), $manager->can('approve', $definition), $manager->can('start', $definition)]);
        $this->assertSame([false, true], [$starter->can('update', $definition), $starter->can('start', $definition)]);
        $this->assertSame([false, false, false], [$foreign->can('update', $definition), $foreign->can('start', $definition), $foreign->can('view', $definition)]);
    }

    public function test_the_run_right_follows_the_definition(): void
    {
        $definition = $this->define($this->dunning());

        $this->assertTrue(Permission::query()->where('name', 'processes.run.mahnlauf')->exists());
        $this->assertSame(PermissionScope::App, PermissionScopes::of('processes.run.mahnlauf'));
        $this->assertSame(PermissionScope::App, PermissionScopes::of(self::manage()));

        $definition->update(['key' => 'mahnungen']);
        $this->assertTrue(Permission::query()->where('name', 'processes.run.mahnungen')->exists());
        $this->assertFalse(Permission::query()->where('name', 'processes.run.mahnlauf')->exists());

        $definition->delete();
        $this->assertFalse(Permission::query()->where('name', 'like', 'processes.run.%')->exists());
    }

    public function test_instances_are_seen_by_the_starter_and_the_managers_only(): void
    {
        $definition = $this->define($this->dunning());
        $starter = $this->person([$definition->runPermission()], 'Sekretariat');
        $instance = $this->start($definition, ['stichtag' => '2026-12-06'], $starter);

        $this->assertTrue($starter->can('update', $instance));
        $this->assertTrue($this->person([self::manage()])->can('view', $instance));
        $this->assertFalse($this->person([$definition->runPermission()], 'Andere')->can('view', $instance));
        $this->assertSame(ProcessInstance::WAITING, $instance->status);
    }
}
