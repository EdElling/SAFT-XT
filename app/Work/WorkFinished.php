<?php

declare(strict_types=1);

namespace App\Work;

use App\Models\WorkItem;

/**
 * Eine Arbeit ist zu Ende (fertig, fehlgeschlagen oder abgebrochen), ausgelöst von WorkRunner::finish(). Prozesse, die
 * auf sie warten (B-142 P4.3, ARCHITECTURE Nr. 93), laufen damit weiter.
 *
 * @internal
 */
final readonly class WorkFinished
{
    public function __construct(public WorkItem $item) {}
}
