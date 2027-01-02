<?php

declare(strict_types=1);

namespace App\Reports;

use App\DynamicData\Schema\FieldType;
use App\DynamicData\Ui\UrlLink;
use Illuminate\Support\HtmlString;

/** Eine Spalte des Ergebnisses: Feld (Liste), Gruppe oder Wert. */
final readonly class ReportColumn
{
    public const string FIELD = 'field';

    public const string GROUP = 'group';

    public const string MEASURE = 'measure';

    /**
     * @param  array<string, string>|null  $display  angezeigte Namen eines Verknüpfungsfelds je Schlüssel
     * @param  int|null  $scale  Nachkommastellen einer Formel
     * @param  bool  $computed  berechneter Wert bzw. berechnete Listenspalte
     * @param  FieldType|null  $computedType  Ergebnis einer Formel mit Datum (B-167): Date oder DateTime; sonst Dezimalzahl
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $role,
        public ?ResolvedField $field = null,
        public ?string $aggregate = null,
        public ?array $display = null,
        public ?int $scale = null,
        public bool $computed = false,
        public ?FieldType $computedType = null,
    ) {}

    /**
     * Dieselbe Spalte mit den angezeigten Namen eines Verknüpfungsfelds (Schlüssel → Name).
     *
     * @param  array<string, string>  $display
     */
    public function withDisplay(array $display): self
    {
        return new self($this->key, $this->label, $this->role, $this->field, $this->aggregate, $display, $this->scale, $this->computed, $this->computedType);
    }

    /** Wertetyp der Spalte; Anzahl ist eine Ganzzahl, Datums-Stufen sind Text. */
    public function type(): FieldType
    {
        return match (true) {
            // Formel: Dezimalzahl mit den gewählten Nachkommastellen, mit Ergebnis Datum ein Datum (B-167).
            $this->computed => $this->computedType ?? FieldType::Decimal,
            // Werte der Kind-Datensätze (B-239): fertig formatierter Text.
            $this->aggregate === null && $this->field?->isChildList() === true => FieldType::String,
            $this->display !== null && $this->aggregate === null => FieldType::String,
            in_array($this->aggregate, ['count', 'count_distinct'], true) => FieldType::Integer,
            $this->aggregate === 'avg' => FieldType::Decimal,
            $this->field?->bucket !== null && $this->aggregate === null => FieldType::String,
            default => $this->field?->type() ?? FieldType::String,
        };
    }

    /** Wert eines Felds vom Typ URL (B-254), der als Link erscheinen kann; nicht bei Kennzahlen und Kind-Listen. */
    public function isUrl(): bool
    {
        return ! $this->computed && $this->aggregate === null && $this->display === null
            && $this->field?->bucket === null && $this->field?->isChildList() === false
            && $this->field->field->type === FieldType::Url;
    }

    /** Link in neuem Tab oder null, wenn die Spalte keine Adressen zeigt oder der Wert keine sichere ist. */
    public function link(mixed $value): ?HtmlString
    {
        return $this->isUrl() ? UrlLink::html($this->field?->field, $value) : null;
    }

    public function isNumeric(): bool
    {
        return in_array($this->type(), [FieldType::Integer, FieldType::Decimal], true);
    }
}
