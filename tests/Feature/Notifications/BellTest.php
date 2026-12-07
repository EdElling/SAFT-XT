<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Models\ScheduledTask;
use App\Models\TaskRun;
use App\Models\User;
use App\Models\WorkItem;
use App\Plugins\Api\Saft;
use App\Tasks\TaskNotifier;
use App\Work\WorkNotifier;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\InteractsWithAdmin;
use Tests\TestCase;

/**
 * Links in der Glocke (B-221, Nr. 64): Hintergrundarbeit bildet Adressen aus APP_URL. Stimmt sie nicht, darf der
 * gespeicherte Link trotzdem nicht ins Leere führen – eigene Links werden als Pfad gespeichert, fremde bleiben.
 */
class BellTest extends TestCase
{
    use InteractsWithAdmin;
    use RefreshDatabase;

    private const string WRONG = 'https://falsch.example:8000';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAdminStructure();

        // Wie im Web-Cron mit falscher APP_URL: Adressen entstehen aus der Konfiguration, nicht aus einer Anfrage.
        config(['app.url' => self::WRONG]);
        URL::forceRootUrl(self::WRONG);
    }

    public function test_finished_work_links_to_its_path(): void
    {
        $admin = $this->superAdmin();
        $item = WorkItem::query()->create(['type' => 'recompute', 'parameters' => [], 'user_id' => $admin->id, 'status' => WorkItem::DONE, 'message' => 'fertig']);

        app(WorkNotifier::class)->concluded($item);

        $this->assertSame(['/admin/work-items/'.$item->getRouteKey()], $this->urls($admin));
    }

    public function test_a_failed_task_links_to_its_path(): void
    {
        $admin = $this->superAdmin();
        $task = ScheduledTask::query()->orderBy('id')->firstOrFail();

        app(TaskNotifier::class)->failed($task, new TaskRun(['message' => 'Quelle nicht erreichbar']));

        $this->assertSame(['/admin/scheduled-tasks/'.$task->getRouteKey().'/edit'], $this->urls($admin));
    }

    public function test_plugins_keep_foreign_links_and_groups_are_shortened_too(): void
    {
        $user = $this->superAdmin();

        Saft::notify($user, Notification::make()->title('Hallo')->actions([
            Action::make('own')->url(self::WRONG.'/admin/lagerspiegel?artikel=7#bestand'),
            Action::make('foreign')->url('https://example.org/hilfe'),
            Action::make('relative')->url('/admin'),
            ActionGroup::make([Action::make('nested')->url(self::WRONG.'/admin/work-items')]),
        ]));

        $actions = $user->notifications()->sole()->data['actions'];

        $this->assertSame(
            ['/admin/lagerspiegel?artikel=7#bestand', 'https://example.org/hilfe', '/admin', '/admin/work-items'],
            [$actions[0]['url'], $actions[1]['url'], $actions[2]['url'], $actions[3]['actions'][0]['url']],
        );
    }

    /** @return list<string|null> */
    private function urls(User $user): array
    {
        return $user->notifications()->get()->flatMap(static fn ($notification): array => array_column($notification->data['actions'], 'url'))->values()->all();
    }
}
