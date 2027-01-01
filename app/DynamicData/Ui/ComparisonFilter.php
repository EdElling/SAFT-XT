<?php

declare(strict_types=1);

namespace App\DynamicData\Ui;

use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Reports\Comparison;
use App\Reports\DefinitionResolver;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\FusedGroup;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filter der Datenansicht für Zahlen und Datumswerte mit Vergleichsoperator (B-208): Operatoren, Begriffe und Bedeutung wie
 * in den Auswertungen (DefinitionResolver, Comparison).
 *
 * Zustand: EmptyFilter::CONTENT trägt den Operator, ohne Angabe „zwischen“ mit from/until (eine Seite darf fehlen); sonst
 * value bzw. days. Zustände von vor B-208 (from/until, dazu „leer“ oder „gefüllt“) gelten damit unverändert.
 * Unbekannte Operatoren und ungültige Werte schränken nicht ein.
 */
final class ComparisonFilter
{
    private const string VALUE = 'value';

    private const string DAYS = 'days';

    private const string FROM = 'from';

    private const string UNTIL = 'until';

    /** @param  bool  $empty  mit „ist leer“ und „ist nicht leer“ (nicht für Felder, die nie leer sind) */
    public static function make(CustomField $field, bool $empty): Filter
    {
        return Filter::make($field->name)
            ->schema([FusedGroup::make([
                Select::make(EmptyFilter::CONTENT)
                    ->label(__('data.filters.operator', ['field' => $field->label]))
                    ->options(self::options($field, $empty))
                    ->placeholder(__('reports.operators.between'))
                    ->live()
                    ->afterStateUpdated(static function (Set $set, ?string $state): void {
                        // Eingaben, die der neue Operator nicht zeigt, sollen nicht unsichtbar weiter wirken.
                        foreach (array_diff([self::VALUE, self::DAYS, self::FROM, self::UNTIL], self::inputs($state)) as $input) {
                            $set($input, null);
                        }
                    })
                    ->columnSpanFull(),
                self::input($field, self::FROM)->label(__('data.filters.from', ['field' => $field->label]))->prefix(__('data.filters.from_short')),
                self::input($field, self::UNTIL)->label(__('data.filters.until', ['field' => $field->label]))->prefix(__('data.filters.until_short')),
                self::input($field, self::VALUE)->label(__('data.filters.value', ['field' => $field->label]))->placeholder(__('reports.ui.value'))->columnSpanFull(),
                ...(self::isDate($field) ? [
                    TextInput::make(self::DAYS)
                        ->label(__('data.filters.days', ['field' => $field->label]))
                        ->prefix(__('reports.ui.days'))
                        ->integer()
                        ->minValue(1)
                        ->maxValue(Comparison::MAX_DAYS)
                        ->visible(self::shows(self::DAYS))
                        ->columnSpanFull(),
                ] : []),
            ])->label($field->label)->columns(2)])
            ->query(static function (Builder $query, array $data) use ($field): Builder {
                EmptyFilter::content($query, $field, $data);

                foreach (self::conditions($field, $data) as [$op, $value]) {
                    self::apply($query, $field, $op, $value);
                }

                return $query;
            })
            ->indicateUsing(static fn (array $data): array => array_values(array_filter([
                self::indicator($field, $data),
                EmptyFilter::indicator($field, $data),
            ])));
    }

    /** @return array<string, string> */
    private static function options(CustomField $field, bool $empty): array
    {
        $options = [];

        foreach (self::operators($field) as $op) {
            $options[$op] = __('reports.operators.'.$op);
        }

        return $empty
            ? [...$options, EmptyFilter::EMPTY => __('reports.operators.is_empty'), EmptyFilter::FILLED => __('reports.operators.not_empty')]
            : $options;
    }

    /**
     * Operatoren der Auswertungen; „zwischen“ ist die Vorgabe ohne Angabe, „ist einer von“ gibt es hier nicht.
     *
     * @return list<string>
     */
    private static function operators(CustomField $field): array
    {
        return array_values(array_diff(DefinitionResolver::OPERATORS[self::isDate($field) ? 'date' : 'number'], ['between', 'in']));
    }

    private static function isDate(CustomField $field): bool
    {
        return in_array($field->valueType(), [FieldType::Date, FieldType::DateTime], true);
    }

    /**
     * Eingaben, die zu einem Operator gehören.
     *
     * @return list<string>
     */
    private static function inputs(?string $op): array
    {
        return match (true) {
            blank($op) => [self::FROM, self::UNTIL],
            in_array($op, DefinitionResolver::DAYS_OPERATORS, true) => [self::DAYS],
            in_array($op, [EmptyFilter::EMPTY, EmptyFilter::FILLED, ...DefinitionResolver::NO_VALUE_OPERATORS], true) => [],
            default => [self::VALUE],
        };
    }

    private static function input(CustomField $field, string $name): DatePicker|TextInput
    {
        $input = self::isDate($field) ? DatePicker::make($name) : TextInput::make($name)->numeric();

        return $input->visible(self::shows($name));
    }

    /** Sichtbar zum gewählten Operator; von/bis auch, wenn ein Zustand von vor B-208 sie mit „leer/gefüllt“ verbindet. */
    private static function shows(string $name): Closure
    {
        return static fn (Get $get): bool => in_array($name, self::inputs($get(EmptyFilter::CONTENT)), true)
            || (in_array($get(EmptyFilter::CONTENT), [EmptyFilter::EMPTY, EmptyFilter::FILLED], true)
                && in_array($name, [self::FROM, self::UNTIL], true) && filled($get($name)));
    }

    /**
     * Wirksame Bedingungen eines Zustands.
     *
     * @param  array<string, mixed>  $data
     * @return list<array{string, mixed}>
     */
    private static function conditions(CustomField $field, array $data): array
    {
        $op = $data[EmptyFilter::CONTENT] ?? null;

        if (blank($op) || in_array($op, [EmptyFilter::EMPTY, EmptyFilter::FILLED], true)) {
            $conditions = [
                ['gte', self::valid($field, $data[self::FROM] ?? null)],
                ['lte', self::valid($field, $data[self::UNTIL] ?? null)],
            ];
        } elseif (! in_array($op, self::operators($field), true)) {
            return [];
        } elseif (in_array($op, DefinitionResolver::NO_VALUE_OPERATORS, true)) {
            return [[$op, null]];
        } elseif (in_array($op, DefinitionResolver::DAYS_OPERATORS, true)) {
            $days = filter_var($data[self::DAYS] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => Comparison::MAX_DAYS]]);
            $conditions = [[$op, $days === false ? null : $days]];
        } else {
            $conditions = [[$op, self::valid($field, $data[self::VALUE] ?? null)]];
        }

        return array_values(array_filter($conditions, static fn (array $condition): bool => $condition[1] !== null));
    }

    /** Zahl bzw. Tag (JJJJ-MM-TT) oder null. */
    private static function valid(CustomField $field, mixed $value): int|float|string|null
    {
        if (! self::isDate($field)) {
            return is_numeric($value) ? $value : null;
        }

        return is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            ? $m[0]
            : null;
    }

    /** @param  Builder<*>  $query */
    private static function apply(Builder $query, CustomField $field, string $op, mixed $value): void
    {
        $column = $query->qualifyColumn($field->name);

        if (! self::isDate($field)) {
            Comparison::number($query->getQuery(), $column, $op, $value, $field->valueType() === FieldType::Integer);

            return;
        }

        // whereDate statt eines Zeitpunkts: gilt auch für angebundene Tabellen, deren Datenbank Zeitpunkte anders liest.
        [$from, $until] = Comparison::period($op, $value);

        if ($from !== null) {
            $query->whereDate($column, '>=', $from->format('Y-m-d'));
        }

        if ($until !== null) {
            $query->whereDate($column, '<', $until->format('Y-m-d'));
        }
    }

    /**
     * Kärtchen mit Operator und Wert; „ist leer“ und „ist nicht leer“ kommen aus EmptyFilter.
     *
     * @param  array<string, mixed>  $data
     */
    private static function indicator(CustomField $field, array $data): ?Indicator
    {
        $conditions = self::conditions($field, $data);

        if ($conditions === []) {
            return null;
        }

        $text = static fn (string $op, mixed $value): string => in_array($op, DefinitionResolver::DAYS_OPERATORS, true)
            ? (string) $value
            : __('reports.describe.quoted', ['value' => Comparison::text($field, $value)]);

        return Indicator::make(count($conditions) === 2
            ? Comparison::sentence($field->label, 'between', [$text('gte', $conditions[0][1]), $text('lte', $conditions[1][1])])
            : Comparison::sentence($field->label, $conditions[0][0], [$text($conditions[0][0], $conditions[0][1])]));
    }
}
