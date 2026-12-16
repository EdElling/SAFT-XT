<?php

declare(strict_types=1);
use App\Processes\Patterns\AcknowledgePattern;
use App\Processes\Patterns\ApprovalPattern;
use App\Processes\Patterns\FollowUpPattern;
use App\Processes\Patterns\InputPattern;

return [
    /*
    | Start von Hand am Datensatz (B-272 W1): höchstens so viele markierte Datensätze je Klick, je Datensatz eine
    | Instanz. Die ersten Stücke laufen im Request; ohne .env-Variable.
    */
    'manual_start_max' => 50,

    /*
    | Mitgelieferte Muster (B-272 W2, ARCHITECTURE Nr. 106): von der Verwaltung je Tabelle eingeschaltet, als Kopie ein
    | gewöhnlicher Prozess. Reihenfolge = Reihenfolge im Dialog „Muster einschalten“.
    */
    'patterns' => [
        ApprovalPattern::class,
        InputPattern::class,
        FollowUpPattern::class,
        AcknowledgePattern::class,
    ],
];
