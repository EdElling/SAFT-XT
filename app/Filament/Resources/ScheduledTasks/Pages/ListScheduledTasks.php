<?php

declare(strict_types=1);

namespace App\Filament\Resources\ScheduledTasks\Pages;

use App\Filament\Concerns\HasAppTabs;
use App\Filament\Concerns\HeaderActionsInTable;
use App\Filament\Resources\ScheduledTasks\ScheduledTaskResource;
use App\Models\ScheduledTask;
use App\Tasks\TaskRunner;
use App\Tasks\WebCronConfig;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\HtmlString;

class ListScheduledTasks extends ListRecords
{
    use HasAppTabs;
    use HeaderActionsInTable;

    protected function appTabsWithSystem(): bool
    {
        return true;
    }

    protected static string $resource = ScheduledTaskResource::class;

    public function getSubheading(): string|HtmlString|null
    {
        $text = e(__('tasks.description'));

        if (! app(TaskRunner::class)->schedulerAlive() && ScheduledTask::query()->where('is_active', true)->exists()) {
            $text .= '<br><span class="text-warning-600 dark:text-warning-400 font-medium" data-scheduler-missing>⚠ '.e(__('tasks.scheduler_missing')).'</span>';
        }

        if (($webCron = WebCronConfig::lastCall()) !== null) {
            $text .= '<br><span data-web-cron-last-call>'.e(__('tasks.console.web_cron', ['time' => $webCron->setTimezone((string) config('app.timezone'))->format('d.m.Y H:i')])).'</span>';
        }

        return new HtmlString($text);
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    protected function appTabsPermission(): ?string
    {
        return 'tasks.view';
    }
}
