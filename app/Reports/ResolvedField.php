<?php

declare(strict_types=1);

namespace App\Reports;

use App\DynamicData\Schema\FieldType;
use App\DynamicData\Schema\SystemFields;
use App\Models\CustomField;
use App\Models\CustomTable;

/** Ein Feld der Auswertung, aufgelöst: Tabelle, Verknüpfungspfad, Alias in der Abfrage. */
final readonly class ResolvedField
{
    /**
     * @param  list<CustomField>  $path  Verknüpfungsfelder ab der Grundtabelle
     * @param  array{alias: string, columns: list<string>, separator: string}|null  $display
     * @param  ResolvedChild|null  $child  Werte der Kind-Datensätze als Liste (B-239); $path, $alias und $display gelten dann in
     *                                     der Unterabfrage ab der Kind-Tabelle
     */
    public function __construct(
        public string $key,
        public CustomField $field,
        public CustomTable $table,
        public array $path,
        public string $alias,
        public ?string $bucket,
        public string $label,
        public ?array $display = null,
        public ?ResolvedChild $child = null,
    ) {}

    /**
     * Verknüpfungsfeld in Zeilen, Spalten oder Liste: Anzeige über die Anzeigefelder des verknüpften Datensatzes
     * (gruppiert wird weiter nach dem Schlüssel).
     *
     * @param  array{alias: string, columns: list<string>, separator: string}  $display
     */
    public function withDisplay(array $display): self
    {
        return new self($this->key, $this->field, $this->table, $this->path, $this->alias, $this->bucket, $this->label, $display, $this->child);
    }

    /** Dasselbe Feld aus den Kind-Datensätzen (B-239). */
    public function withChild(ResolvedChild $child): self
    {
        return new self($this->key, $this->field, $this->table, $this->path, $this->alias, $this->bucket, $this->label, $this->display, $child);
    }

    /** Ein einzelner Wert aus der Liste (zum Formatieren, B-239). */
    public function withoutChild(): self
    {
        return new self($this->key, $this->field, $this->table, $this->path, $this->alias, $this->bucket, $this->label, $this->display);
    }

    /** Werte der Kind-Datensätze als Liste in einer Zelle (B-239). */
    public function isChildList(): bool
    {
        return $this->child !== null;
    }

    /** @return list<string> Aliase der Anzeigespalten in der Abfrage */
    public function displayKeys(): array
    {
        return array_map(fn (int $i): string => $this->key.'__d'.$i, array_keys($this->display['columns'] ?? []));
    }

    /** Gespeicherter Wertetyp (berechnete Felder: Ganz- bzw. Dezimalzahl). */
    public function type(): FieldType
    {
        return $this->field->valueType();
    }

    /** Angelegt bzw. geändert von (B-183) oder Benutzer-Feld (B-020 Z1b): der Wert ist eine Benutzer-ID, angezeigt wird der Name. */
    public function isPerson(): bool
    {
        return SystemFields::isPerson($this->field);
    }

    public function isNumeric(): bool
    {
        return in_array($this->type(), [FieldType::Integer, FieldType::Decimal], true);
    }

    public function isTemporal(): bool
    {
        return in_array($this->type(), [FieldType::Date, FieldType::DateTime], true);
    }

    /**
     * Datumswert in einer Formel (B-167): 'date' bzw. 'datetime' für Datumsfelder ohne Stufe (eine Stufe macht aus dem
     * Datum Text), sonst null.
     */
    public function formulaDateType(): ?string
    {
        return match (true) {
            $this->bucket !== null => null,
            $this->type() === FieldType::Date => 'date',
            $this->type() === FieldType::DateTime => 'datetime',
            default => null,
        };
    }

    public function column(): string
    {
        return $this->alias.'.'.$this->field->name;
    }
}
