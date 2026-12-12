<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\ProcessWait as BaseProcessWait;

/**
 * Offener Wartepunkt einer Instanz auf einen Datensatz (`wait when`, B-142 P3.2, ARCHITECTURE Nr. 87, PROCESSES.md
 * §7.2): das Abonnement, über das der Schreibweg die Instanz weckt. Verwaltet von App\Processes\ProcessWaits; ohne
 * Änderungsprotokoll, die Instanz ist das Protokoll.
 */
class ProcessWait extends BaseProcessWait {}
