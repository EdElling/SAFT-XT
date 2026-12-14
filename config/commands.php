<?php

declare(strict_types=1);

use App\Commands\Data\ExportStart;
use App\Commands\Data\ImportStart;
use App\Commands\Documents\DocumentGenerate;
use App\Commands\Files\FileAttach;
use App\Commands\Files\FileDetach;
use App\Commands\Menus\MenuCreate;
use App\Commands\Menus\MenuUpdate;
use App\Commands\Messages\Mail;
use App\Commands\Messages\Notify;
use App\Commands\Processes\ProcessPause;
use App\Commands\Processes\ProcessStatus;
use App\Commands\Records\RecordCount;
use App\Commands\Records\RecordCreate;
use App\Commands\Records\RecordDelete;
use App\Commands\Records\RecordGet;
use App\Commands\Records\RecordRestore;
use App\Commands\Records\RecordSearch;
use App\Commands\Records\RecordStatistics;
use App\Commands\Records\RecordUpdate;
use App\Commands\Records\RecordUpdateWhere;
use App\Commands\Reports\ReportCreate;
use App\Commands\Reports\ReportDelete;
use App\Commands\Reports\ReportRun;
use App\Commands\Reports\ReportUpdate;
use App\Commands\Tasks\TaskCreate;
use App\Commands\Work\WorkStart;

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
        RecordUpdateWhere::class,
        DocumentGenerate::class,
        FileAttach::class,
        FileDetach::class,
        ReportRun::class,
        ReportCreate::class,
        ReportUpdate::class,
        ReportDelete::class,
        MenuCreate::class,
        MenuUpdate::class,
        ExportStart::class,
        ImportStart::class,
        WorkStart::class,
        Notify::class,
        Mail::class,
        TaskCreate::class,
        ProcessStatus::class,
        ProcessPause::class,
    ],

    // Höchstens so viele Datensätze ändert bzw. legt ein Befehl über eine Menge in einer Transaktion an
    // (record.update_where, record.create_each im Lauf; B-142 P1b.2, PROCESSES.md Frage 25); 0 = ohne Grenze.
    // Grössere Mengen gehören in einen Lauf mit select und foreach (eine Transaktion je Treffer).
    'set_max' => (int) env('PROCESS_SET_MAX', 200),

    // Höchstens so viele MB Anhänge hat eine E-Mail eines Laufs oder Prozesses zusammen (`mail` mit `attach`, Ergebnisse von
    // Auswertungen; B-142 P4.2, Nr. 92). Darüber scheitert der Schritt, bevor etwas versandt wird. Bewusst ohne .env-Variable.
    'mail_attach_max_mb' => 10,

    // Höchsttiefe einer Kette von Regeln (B-142 P2.2, RULES.md §7.2): Eine Regel nachher schreibt einen Datensatz, der
    // wieder Regeln auslöst. Darüber bricht SAFT ab und rollt die ganze Änderung zurück. Bewusst ohne .env-Variable.
    'rule_chain_max_depth' => 5,

    // Höchstens so viele persönliche Benachrichtigungen je Person und App (B-142 P2.4, Nr. 82): Jede rechnet bei jedem
    // Speichern ihrer Tabelle mit. Bewusst ohne .env-Variable.
    'personal_rules_max' => 20,
];
