<?php

declare(strict_types=1);

namespace App\Apps;

/**
 * Model, dessen App sich beim Speichern aus anderen Angaben ergibt (Menüeintrag aus Tabelle oder Gruppe,
 * Tabellenverknüpfung aus der Quelltabelle, Aufgabe aus Tabelle oder App-Parameter). Der saving-Hook und die Prüfung
 * beim Speichern (StoresInPermittedApp, B-187 A1) rufen dieselbe Methode: geprüft wird die resultierende App.
 */
interface DerivesAppId
{
    /** Setzt app_id aus den übrigen Angaben, soweit sie sich daraus ergibt. */
    public function deriveAppId(): void;
}
