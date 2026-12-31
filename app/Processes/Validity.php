<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Geltung (B-275/E2, WORKFLOWS.md Abschnitt 4 und §9 Leitplanke 10): einmalig, persönlich oder für alle. Die eine Stelle,
 * die sie für Instanzen und Definitionen bestimmt, anzeigt und filtert; unabhängig von der Herkunft.
 */
enum Validity: string
{
    case Once = 'once';
    case Personal = 'personal';
    case Everyone = 'everyone';

    /** Null, wenn die Definition der Instanz gelöscht ist: Sie ist nicht einmalig, und SAFT kennt ihre Geltung nicht mehr. */
    public static function ofInstance(ProcessInstance $instance): ?self
    {
        return match (true) {
            $instance->isAdHoc() => self::Once,
            $instance->process_definition === null => null,
            default => self::ofDefinition($instance->process_definition),
        };
    }

    public static function ofDefinition(ProcessDefinition $definition): self
    {
        return $definition->isPersonal() ? self::Personal : self::Everyone;
    }

    /** Bezeichnung, bei Persönlichem mit dem Namen der Person; „Definition gelöscht“ ohne bekannte Geltung. */
    public static function text(ProcessInstance|ProcessDefinition $record): string
    {
        $definition = $record instanceof ProcessDefinition ? $record : $record->process_definition;

        return match ($record instanceof ProcessDefinition ? self::ofDefinition($record) : self::ofInstance($record)) {
            self::Personal => (string) __('processes.ui.personal.badge', ['user' => $definition?->ownerName() ?? '–']),
            self::Once => self::Once->label(),
            self::Everyone => self::Everyone->label(),
            null => (string) __('processes.validity.deleted'),
        };
    }

    public static function color(ProcessInstance|ProcessDefinition $record): string
    {
        return match ($record instanceof ProcessDefinition ? self::ofDefinition($record) : self::ofInstance($record)) {
            self::Once => 'warning',
            self::Personal => 'info',
            self::Everyone => 'success',
            null => 'gray',
        };
    }

    public function label(): string
    {
        return (string) __('processes.validity.'.$this->value);
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query  Instanzen
     * @return Builder<TModel>
     */
    public function instances(Builder $query): Builder
    {
        return match ($this) {
            self::Once => $query->whereNotNull($query->qualifyColumn('definition')),
            self::Personal => $query->whereHas('process_definition', static fn (Builder $definition): Builder => $definition->whereNotNull('owner_id')),
            self::Everyone => $query->whereHas('process_definition', static fn (Builder $definition): Builder => $definition->whereNull('owner_id')),
        };
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query  Definitionen
     * @return Builder<TModel>
     */
    public function definitions(Builder $query): Builder
    {
        return match ($this) {
            self::Once => $query->whereKey([]),
            self::Personal => $query->whereNotNull($query->qualifyColumn('owner_id')),
            self::Everyone => $query->whereNull($query->qualifyColumn('owner_id')),
        };
    }
}
