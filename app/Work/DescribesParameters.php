<?php

declare(strict_types=1);

namespace App\Work;

use App\Models\User;

/**
 * Beschreibt die Parameter einer Art von Arbeit (WorkType) oder Aufgabe (TaskType) maschinenlesbar (AI_AGENTS.md V14,
 * PROCESSES.md §8.7 Punkt 3, B-142 P4.3, ARCHITECTURE Nr. 93). Nur Arten mit diesem Interface lassen sich aus Läufen,
 * Prozessen und später vom Assistenten starten (Befehl `work.start`); wer es nicht implementiert, startet nur über die
 * eigene Oberfläche bzw. Saft::startWork().
 *
 * Das Schema ist JSON-Schema in der Teilmenge des Befehlskatalogs: ein Objekt mit `properties` (`type` string, integer,
 * number oder boolean; `format: date` für ein Datum; `enum`, `minimum`, `maximum`, `default`, `title`, `description`)
 * und `required`. Auf der obersten Ebene sagt `x-effect`, was die Arbeit bewirkt: `read` (liest nur), `write`
 * (schreibt in SAFT) oder `external` (wirkt nach aussen); ohne Angabe gilt `external`, und ein Schritt, der die Arbeit
 * startet, gilt als heikel. Beispiel:
 *
 *     ['type' => 'object', 'x-effect' => 'write', 'required' => ['stichtag'], 'additionalProperties' => false,
 *      'properties' => ['stichtag' => ['type' => 'string', 'format' => 'date', 'title' => 'Stichtag']]]
 *
 * @api
 */
interface DescribesParameters
{
    /** @return array<string, mixed> JSON-Schema der Parameter, wie sie in prepare() bzw. run() ankommen */
    public function parameterSchema(): array;

    /**
     * Darf diese Person die Art in der App mit diesen Parametern starten? Gefragt beim Start als Person und bei der
     * Freigabe einer Definition (dann nur mit den Parametern, die dort feste Werte sind).
     *
     * @param  array<string, mixed>  $parameters
     */
    public function authorizeStart(User $user, int $appId, array $parameters): bool;
}
