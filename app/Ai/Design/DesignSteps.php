<?php

declare(strict_types=1);

namespace App\Ai\Design;

use App\Ai\Agent\AppAutomationProfile;
use App\Ai\Agent\AppMenusProfile;
use App\Ai\Agent\AppReportsProfile;
use App\Ai\Agent\AppRolesProfile;
use App\Ai\Agent\AppTemplatesProfile;
use App\Ai\Agent\DesignStepProfile;

/**
 * Die Schritte des Assistenten · Gestalten nach dem Datenmodell, in der Reihenfolge der Seite „App gestalten“
 * (B-051 P6b.1b, Nr. 71, Punkt 1).
 */
final class DesignSteps
{
    /** @var array<string, class-string<DesignStep>> */
    public const array STEPS = [
        ReportsStep::KEY => ReportsStep::class,
        MenusStep::KEY => MenusStep::class,
        RolesStep::KEY => RolesStep::class,
        AutomationStep::KEY => AutomationStep::class,
        TemplatesStep::KEY => TemplatesStep::class,
    ];

    /** @var array<string, class-string<DesignStepProfile>> Profil je Schritt (Nr. 71, Punkt 2) */
    public const array PROFILES = [
        ReportsStep::KEY => AppReportsProfile::class,
        MenusStep::KEY => AppMenusProfile::class,
        RolesStep::KEY => AppRolesProfile::class,
        AutomationStep::KEY => AppAutomationProfile::class,
        TemplatesStep::KEY => AppTemplatesProfile::class,
    ];

    public static function has(?string $key): bool
    {
        return $key !== null && isset(self::STEPS[$key]);
    }

    public static function get(string $key): DesignStep
    {
        return app(self::STEPS[$key] ?? throw new \InvalidArgumentException("Unknown design step {$key}."));
    }
}
