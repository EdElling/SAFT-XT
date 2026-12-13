<?php

declare(strict_types=1);

namespace App\Filament\Resources\MyTasks\Pages;

use App\Filament\Resources\MyTasks\MyTaskResource;
use Filament\Resources\Pages\ListRecords;

/** Meine Aufgaben (B-142 P3.3): offene zuerst, nach Frist. */
class ListMyTasks extends ListRecords
{
    protected static string $resource = MyTaskResource::class;

    public function getSubheading(): ?string
    {
        return __('human_tasks.description');
    }
}
