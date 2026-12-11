<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\AppTestDataRecord as BaseAppTestDataRecord;

/**
 * Ein Testdatensatz (B-241, Nr. 75): Tabelle und Schlüssel. Technische Zuordnung ohne eigenes Protokoll; der Datensatz
 * selbst steht mit der Kennung des Laufs im Änderungsprotokoll, der Lauf (AppTestData) im Audit.
 */
class AppTestDataRecord extends BaseAppTestDataRecord {}
