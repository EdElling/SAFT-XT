<?php

declare(strict_types=1);

use App\Commands\Messages\Notify;
use App\Commands\Records\RecordCount;
use App\Commands\Records\RecordCreate;
use App\Commands\Records\RecordDelete;
use App\Commands\Records\RecordGet;
use App\Commands\Records\RecordRestore;
use App\Commands\Records\RecordSearch;
use App\Commands\Records\RecordStatistics;
use App\Commands\Records\RecordUpdate;

/*
| Befehlskatalog (ARCHITECTURE Nr. 47, PROCESSES.md §5): was Regeln, Prozesse, der Assistent, Plugins und später REST
| und MCP in der Fachanwendung tun. Neue Befehle: Klasse mit App\Commands\Command anlegen und hier eintragen;
| CommandOutputSchemaTest prüft Schemata und Datenstufen. Befehle aus Plugins (SaftPlugin::commands()) kommen mit P7.
*/
return [
    'commands' => [
        RecordSearch::class,
        RecordGet::class,
        RecordCount::class,
        RecordStatistics::class,
        RecordCreate::class,
        RecordUpdate::class,
        RecordDelete::class,
        RecordRestore::class,
        Notify::class,
    ],
];
