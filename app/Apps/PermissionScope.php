<?php

declare(strict_types=1);

namespace App\Apps;

/**
 * Klasse eines Rechts (B-187 A1, ARCHITECTURE Nr. 60): App-Rechte enden an der App der Rolle, Systemrechte wirken nur
 * über ein Profil, persönliche Rechte betreffen nur die eigenen Daten der Person.
 */
enum PermissionScope: string
{
    case App = 'app';
    case System = 'system';
    case Personal = 'personal';
}
