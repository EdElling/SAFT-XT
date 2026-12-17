<?php

declare(strict_types=1);

namespace App\Ai\Design;

use App\Models\App;
use App\Models\User;

/**
 * Ein Schritt, der Regeln, Läufe und Prozesse gestaltet (B-051 P6b.3a, #305): Sein Stand ist die Definition der App
 * **mit** Automatisierungen in der neuesten Version (wie der ChangePlanner vergleicht), damit ein Entwurf in SAFT nicht
 * als Abweichung erscheint. Nach dem Ausführen des Plans setzt er, was nicht ins Paket gehört (Herkunft eines Musters).
 */
interface DesignsAutomations
{
    /**
     * Nach dem Ausführen des Plans, mit der angewendeten Definition.
     *
     * @param  array<string, mixed>  $definition
     */
    public function applied(App $app, array $definition, User $user): void;
}
