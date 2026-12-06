<?php

declare(strict_types=1);

namespace App\Commands;

/**
 * Datenstufe (ARCHITECTURE Nr. 55, AI_AGENTS.md §5.2): was ein Modell sehen darf. Im Ausgabeschema eines Befehls steht
 * sie je Eigenschaft unter dem Schlüssel `x-data-level` (Nr. 53); ohne Angabe gilt Stufe 3.
 */
enum DataLevel: int
{
    /** Schlüsselwort im Ausgabeschema. */
    public const string KEYWORD = 'x-data-level';

    /** Metadaten: Schema, Regeln, Rechte, Menü, Handbücher, Definitionen. */
    case Metadata = 0;

    /** Statistik: Anzahlen, Füllgrade, Wertebereiche, Anzahl verschiedener Werte. */
    case Statistics = 1;

    /** Auswahlwerte und Beispielformate. */
    case ChoiceValues = 2;

    /** Datensätze, Schlüssel von Datensätzen und Dateien. */
    case Records = 3;
}
