<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\CustomTable;

/** Ein Baustein, der eine Person fest als Empfänger nennt (B-292, ARCHITECTURE Nr. 114). */
final readonly class PersonPlace
{
    /**
     * @param  string  $command  `notify`, `mail`, `task.create`, `human`; leer, wenn der Prüfer den Baustein nicht erreicht
     * @param  CustomTable|null  $table  Tabelle, die die Person sehen muss
     * @param  bool  $live  freigegebene, aktive Version oder Version mit offenen Instanzen (kein Entwurf)
     * @param  bool  $receives  bekommt heute (aktiv, in der App, sieht die Tabelle)
     * @param  bool  $sole  ohne die Person bleibt niemand
     * @param  bool  $blocksSaving  ohne die Person hält die Regel das Speichern auf
     */
    public function __construct(
        public string $command,
        public ?CustomTable $table,
        public bool $live,
        public bool $receives,
        public bool $sole,
        public bool $blocksSaving,
    ) {}
}
