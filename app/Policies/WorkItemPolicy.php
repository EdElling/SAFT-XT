<?php

declare(strict_types=1);

namespace App\Policies;

use App\Apps\AppPermissions;
use App\Models\User;
use App\Models\WorkItem;

/**
 * Arbeiten (Fundament 2, F3a): Eigene sieht und bricht jede Person ab; fremde sieht sie mit work.view_any, bricht sie
 * mit work.cancel_any ab und sieht Fehlerdetails mit work.details – jeweils in der App der Arbeit, Arbeiten ohne App
 * nur über ein Profil (B-187 A1, Nr. 60). Angelegt werden Arbeiten nur von SAFT selbst, geändert nie von Hand.
 */
class WorkItemPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, WorkItem $item): bool
    {
        return $item->user_id === $user->id || AppPermissions::can($user, 'work.view_any', $item->app_id);
    }

    public function cancel(User $user, WorkItem $item): bool
    {
        return $item->isOpen() && ($item->user_id === $user->id || AppPermissions::can($user, 'work.cancel_any', $item->app_id));
    }

    public function details(User $user, WorkItem $item): bool
    {
        return $item->error_detail !== null && $this->view($user, $item) && AppPermissions::can($user, 'work.details', $item->app_id);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, WorkItem $item): bool
    {
        return false;
    }

    public function delete(User $user, WorkItem $item): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
