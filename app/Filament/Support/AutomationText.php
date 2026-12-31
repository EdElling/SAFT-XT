<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\Processes\ProcessResource;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Resources\Rules\RuleResource;
use App\Processes\ProcessUsage;
use App\Processes\ProcessUsages;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Art, Versionen und Link einer Regel, eines Laufs, eines Prozesses oder einer flüchtigen Instanz in den Listen „Verwendet
 * in“: im Table-Designer (Nr. 98) und am Benutzer (B-292, Nr. 114).
 */
final class AutomationText
{
    public static function kind(ProcessUsage $usage): string
    {
        $definition = $usage->definition;

        return __('tables.usages.automation_kinds.'.($usage->instance !== null ? 'adhoc' : match (true) {
            $definition?->isRule() => 'rule',
            $definition?->isProcess() => 'process',
            default => 'run',
        }));
    }

    /** @return list<string> persönlich bzw. inaktiv, dann die Versionen */
    public static function state(ProcessUsage $usage): array
    {
        $definition = $usage->definition;
        $parts = [];

        if ($definition?->isPersonal()) {
            $parts[] = __('tables.usages.automation_personal', ['owner' => (string) $definition->owner?->name]);
        } elseif ($definition !== null && ! $definition->is_active) {
            $parts[] = __('tables.usages.automation_inactive');
        }

        foreach ($usage->roles[ProcessUsages::CURRENT] ?? [] as $version) {
            $parts[] = __('tables.usages.automation_current', ['version' => $version]);
        }

        foreach ($usage->roles[ProcessUsages::DRAFT] ?? [] as $version) {
            $parts[] = __('tables.usages.automation_draft', ['version' => $version]);
        }

        foreach ($usage->open as $version => $count) {
            $parts[] = trans_choice('tables.usages.automation_open', $count, ['version' => $version, 'count' => $count]);
        }

        return $parts;
    }

    /** Adresse nur, wo die angemeldete Person das Ziel öffnen darf. */
    public static function link(ProcessUsage $usage): ?string
    {
        if ($usage->instance !== null) {
            return self::url($usage->instance, ProcessInstanceResource::class, 'view');
        }

        $definition = $usage->definition;

        return match (true) {
            $definition === null => null,
            $definition->isRule() => self::url($definition, RuleResource::class, 'edit'),
            $definition->isProcess() => self::url($definition, ProcessResource::class, 'view'),
            default => self::url($definition, ProcessDefinitionResource::class, 'view'),
        };
    }

    private static function url(Model $record, string $resource, string $page): ?string
    {
        try {
            $allowed = $page === 'view' ? $resource::canView($record) : $resource::canEdit($record);

            return $allowed ? $resource::getUrl($page, ['record' => $record]) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
