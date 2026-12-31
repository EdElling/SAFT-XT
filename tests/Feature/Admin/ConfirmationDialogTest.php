<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Models\App;
use App\Models\Role;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\InteractsWithAdmin;
use Tests\TestCase;

/** Rückfragen als Ja/Nein-Fragen (ARCHITECTURE Nr. 68, B-266). */
class ConfirmationDialogTest extends TestCase
{
    use InteractsWithAdmin;
    use RefreshDatabase;

    /** @return array<string, array{string, string, string}> */
    public static function languages(): array
    {
        return ['de' => ['de', 'Ja', 'Nein'], 'en' => ['en', 'Yes', 'No'], 'fr' => ['fr', 'Oui', 'Non'], 'it' => ['it', 'Sì', 'No']];
    }

    #[DataProvider('languages')]
    public function test_every_confirmation_is_answered_with_yes_or_no(string $locale, string $yes, string $no): void
    {
        app()->setLocale($locale);

        foreach ([
            Action::make('ask')->requiresConfirmation(), DeleteAction::make(), DeleteBulkAction::make(),
            ForceDeleteAction::make(), RestoreAction::make(),
        ] as $action) {
            $this->assertSame([$yes, $no], [$action->getModalSubmitActionLabel(), $action->getModalCancelActionLabel()], $action::class);
            $this->assertFalse($action->hasModalDescription(), 'Keine zweite Frage unter der Überschrift');
        }
    }

    public function test_dialogs_with_input_keep_their_own_buttons(): void
    {
        app()->setLocale('de');

        $this->assertSame('Absenden', Action::make('form')->getModalSubmitActionLabel());
        $this->assertSame('Abbrechen', Action::make('form')->getModalCancelActionLabel());
        $this->assertSame('Erstellen', CreateAction::make()->getModalSubmitActionLabel());
        $this->assertSame('Starten', Action::make('start')->modalSubmitActionLabel('Starten')->getModalSubmitActionLabel());
    }

    public function test_deleting_a_record_asks_with_its_name(): void
    {
        app()->setLocale('de');
        $this->seedAdminStructure();
        $this->actingAs($this->superAdmin());
        $role = Role::create(['name' => 'Aushilfe', 'guard_name' => 'web', 'app_id' => App::query()->value('id')]);

        Livewire::test(ListRoles::class)
            ->mountAction(TestAction::make('delete')->table($role))
            ->assertMountedActionModalSee(['Soll „Aushilfe“ gelöscht werden?', 'Ja', 'Nein'])
            ->assertMountedActionModalDontSee(['Abbrechen', 'Sind Sie sicher'])
            ->callMountedAction();

        $this->assertModelMissing($role);
    }
}
