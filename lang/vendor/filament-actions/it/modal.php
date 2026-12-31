<?php

declare(strict_types=1);

// Kein „Sind Sie sicher …?“ unter der Rückfrage: Die Überschrift ist schon die Ja/Nein-Frage (ARCHITECTURE Nr. 68).
// Ein Leerzeichen, weil ein leerer Text den Schlüssel anzeigen würde; Filament lässt die Zeile dann weg.
return [
    'confirmation' => ' ',
];
