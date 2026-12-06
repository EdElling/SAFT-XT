<?php

declare(strict_types=1);

use App\Commands\Records\RecordCount;
use App\Commands\Records\RecordGet;
use App\Commands\Records\RecordSearch;
use App\Commands\Records\RecordStatistics;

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
    ],
];
