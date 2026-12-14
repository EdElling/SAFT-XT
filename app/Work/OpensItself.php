<?php

declare(strict_types=1);

namespace App\Work;

use App\Models\User;
use App\Models\WorkItem;

/**
 * Eine Art des Kerns, die ihre Arbeit selbst anlegt, weil zum Start mehr gehört als die Zeile in `work_items` (z. B.
 * der Stand „läuft“ beim Datenstand). `work.start` ruft dann open() statt WorkService::open(); getrieben wird die Arbeit
 * wie jede andere nach dem Commit (WorkService::kick()).
 *
 * @internal nicht Teil der Plugin-API
 */
interface OpensItself
{
    /**
     * Arbeit anlegen, ohne sie zu treiben.
     *
     * @param  array<string, mixed>  $parameters  geprüft gegen parameterSchema()
     */
    public function open(array $parameters, ?User $user, int $appId): WorkItem;
}
