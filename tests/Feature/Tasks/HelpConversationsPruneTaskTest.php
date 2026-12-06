<?php

declare(strict_types=1);

namespace Tests\Feature\Tasks;

use App\Models\AiHelpConversation;
use App\Models\AiHelpMessage;
use App\Models\AssistantMessage;
use App\Models\AssistantSession;
use App\Models\ScheduledTask;
use App\Models\TaskRun;
use App\Models\User;
use App\Tasks\TaskRunner;
use App\Tasks\Types\HelpConversationsPruneTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** System-Aufgabe „Hilfe-Unterhaltungen aufräumen“ (B-054). */
class HelpConversationsPruneTaskTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
    }

    private function task(): ScheduledTask
    {
        return ScheduledTask::query()->where('type', HelpConversationsPruneTask::KEY)->where('is_system', true)->sole();
    }

    private function conversation(User $user, int $daysAgo): AiHelpConversation
    {
        $conversation = AiHelpConversation::query()->create(['user_id' => $user->id, 'title' => 'Frage', 'language' => 'de']);
        AiHelpMessage::query()->create(['conversation_id' => $conversation->id, 'role' => AiHelpMessage::USER, 'content' => 'Wie?']);
        $conversation->forceFill(['updated_at' => now()->subDays($daysAgo)])->saveQuietly();

        return $conversation;
    }

    public function test_migration_adds_an_active_daily_task_keeping_180_days(): void
    {
        $task = $this->task();

        $this->assertSame(['daily', '03:50', true, ['days' => 180]], [$task->frequency, $task->at_time, $task->is_active, $task->parameters]);
        $this->assertSame(180, HelpConversationsPruneTask::activeDays());

        $task->update(['is_active' => false]);
        $this->assertNull(HelpConversationsPruneTask::activeDays(), 'Ausgeschaltet: kein Hinweis im Hilfe-Dialog.');
    }

    public function test_conversations_unchanged_beyond_the_period_are_deleted_with_their_messages(): void
    {
        $user = User::factory()->create();
        $old = $this->conversation($user, 181);
        $recent = $this->conversation($user, 179);
        // Sitzungen des Assistenten (B-051 A1a) mit derselben Frist.
        $oldSession = AssistantSession::query()->create(['user_id' => $user->id, 'mode' => 'data', 'title' => 'Frage', 'language' => 'de']);
        $oldSession->assistant_messages()->create(['role' => 'user', 'blocks' => [['type' => 'text', 'text' => 'Wie?']]]);
        $oldSession->forceFill(['updated_at' => now()->subDays(181)])->saveQuietly();
        $recentSession = AssistantSession::query()->create(['user_id' => $user->id, 'mode' => 'data', 'title' => 'Neu', 'language' => 'de']);

        $run = app(TaskRunner::class)->run($this->task(), TaskRun::MANUAL);

        $this->assertSame(ScheduledTask::SUCCESS, $run->status);
        $this->assertSame('1 Hilfe-Unterhaltungen und 1 Assistent-Sitzungen gelöscht.', $run->message);
        $this->assertModelMissing($old);
        $this->assertModelMissing($oldSession);
        $this->assertSame(0, AssistantMessage::query()->where('assistant_session_id', $oldSession->id)->count());
        $this->assertModelExists($recentSession);
        $this->assertSame(0, AiHelpMessage::query()->where('conversation_id', $old->id)->count());
        $this->assertModelExists($recent);

        // Kürzere Frist im Parameter.
        $this->task()->update(['parameters' => ['days' => 30]]);
        app(TaskRunner::class)->run($this->task()->refresh(), TaskRun::MANUAL);
        $this->assertModelMissing($recent);
    }
}
