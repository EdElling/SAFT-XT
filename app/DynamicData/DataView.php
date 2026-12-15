<?php

declare(strict_types=1);

namespace App\DynamicData;

use App\Apps\AppPermissions;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Validation\RecordChecker;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Ansicht eines Menüeintrags vom Typ „Datentabelle“ (menus.view_config, B-265, ARCHITECTURE Nr. 103): Spaltenauswahl und,
 * in einer eingeschränkten Ansicht, die Felder im Formular und davon „nur lesen“ – alles als Feld-IDs (umbenennungssicher).
 * Eine Ansicht, keine Berechtigung: Sie gilt auf der Datenseite und im Schreibweg (WriteOptions::inView()), schützt aber
 * nicht vor dem Lesen. Welche Ansicht für eine Person gilt, entscheidet nur resolve().
 */
final readonly class DataView
{
    /** Schlüssel in view_config. */
    public const string COLUMNS = 'columns';

    public const string FORM = 'form';

    public const string READ_ONLY = 'read_only';

    /**
     * @param  list<int>|null  $columnIds  null = Designer-Vorgabe
     * @param  list<int>|null  $formIds  Felder im Formular (Pflichtfelder stehen immer darin); null = Designer-Vorgabe
     * @param  list<int>  $readOnlyIds  davon nur lesen
     * @param  bool  $allReadOnly  eingeschränkte Tabelle ohne erlaubten Menüeintrag: alles nur lesen
     */
    public function __construct(
        public ?int $menuId = null,
        public ?string $label = null,
        public ?array $columnIds = null,
        public ?array $formIds = null,
        public array $readOnlyIds = [],
        public bool $allReadOnly = false,
    ) {}

    /**
     * Die Ansicht, die für die Person auf der Datenseite der Tabelle gilt – die eine Stelle dafür (Nr. 103).
     *
     * - Volle Ansicht (ohne Einschränkung des Formulars): Super-Admin und wer die Tabelle verwaltet
     *   (custom_tables.update in ihrer App); mit ?view= gelten Bezeichnung und Spalten des Eintrags.
     * - ?view= gilt nur, wenn der Eintrag aktiv und für die Person sichtbar ist (Menu::visibleFor()); sonst übergangen.
     * - Ohne gültiges ?view=: Sieht die Person einen Eintrag ohne Einschränkung, die Vorgabe des Designers; sieht sie nur
     *   eingeschränkte, deren Vereinigung (änderbar, was in einer davon änderbar ist); sieht sie keinen, aber die Tabelle
     *   hat eingeschränkte Einträge, alles nur lesen. Ohne eingeschränkte Einträge wie bisher die Vorgabe.
     */
    public static function resolve(?User $user, CustomTable $table, ?int $requested): self
    {
        $entries = Menu::query()
            ->where('route', DataMenu::ROUTE)
            ->where('route_parameters->table', $table->name)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($user === null || self::seesAll($user, $table)) {
            $menu = $requested === null ? null : $entries->firstWhere('id', $requested);

            return $menu === null ? new self : self::fromMenu($menu, withForm: false);
        }

        $visible = $entries->isEmpty() ? $entries : $entries->whereIn('id', Menu::query()->visibleFor($user)->whereKey($entries->modelKeys())->pluck('id')->all())->values();
        $menu = $requested === null ? null : $visible->firstWhere('id', $requested);

        if ($menu !== null) {
            return self::fromMenu($menu);
        }

        if (! $entries->contains(static fn (Menu $entry): bool => self::isRestricted($entry))) {
            return new self;
        }

        if ($visible->contains(static fn (Menu $entry): bool => ! self::isRestricted($entry))) {
            return new self;
        }

        if ($visible->isEmpty()) {
            return new self(allReadOnly: true);
        }

        return self::union($visible, $table);
    }

    /** Hat die Person immer die volle Ansicht? */
    public static function seesAll(User $user, CustomTable $table): bool
    {
        return $user->isSuperAdmin() || AppPermissions::can($user, 'custom_tables.update', $table->app_id);
    }

    public static function isRestricted(Menu $menu): bool
    {
        return array_key_exists(self::FORM, (array) ($menu->view_config ?? []));
    }

    private static function fromMenu(Menu $menu, bool $withForm = true): self
    {
        $config = (array) ($menu->view_config ?? []);
        $ids = static fn (string $key): ?array => array_key_exists($key, $config) ? array_values(array_map('intval', (array) $config[$key])) : null;

        return new self(
            menuId: $menu->id,
            label: $menu->label,
            columnIds: $ids(self::COLUMNS),
            formIds: $withForm ? $ids(self::FORM) : null,
            readOnlyIds: $withForm ? ($ids(self::READ_ONLY) ?? []) : [],
        );
    }

    /**
     * Mehrere erlaubte eingeschränkte Ansichten: im Formular, was in einer davon steht (Pflichtfelder immer); nur lesbar,
     * was in einer davon nur lesbar und in keiner änderbar ist.
     *
     * @param  Collection<int, Menu>  $entries
     */
    private static function union(Collection $entries, CustomTable $table): self
    {
        $required = $table->fields->filter(static fn (CustomField $field): bool => self::required($table, $field))->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $form = [];
        $readOnly = [];
        $editable = [];

        foreach ($entries as $entry) {
            $one = self::fromMenu($entry);
            $form = [...$form, ...(array) $one->formIds];
            $readOnly = [...$readOnly, ...$one->readOnlyIds];
            $editable = [...$editable, ...array_diff([...(array) $one->formIds, ...$required], $one->readOnlyIds)];
        }

        return new self(formIds: array_values(array_unique($form)), readOnlyIds: array_values(array_unique(array_diff($readOnly, $editable))));
    }

    /** Schränkt die Ansicht das Formular ein (eigene Felder, nur lesen oder alles nur lesen)? */
    public function restricted(): bool
    {
        return $this->formIds !== null || $this->allReadOnly;
    }

    /** Lässt die Ansicht neue Datensätze zu? Nicht, wenn alles nur lesbar ist. */
    public function allowsCreate(): bool
    {
        return ! $this->allReadOnly;
    }

    /** Steht das Feld im Formular der Ansicht? Pflichtfelder immer. */
    public function inForm(CustomTable $table, CustomField $field): bool
    {
        return $this->formIds === null || self::required($table, $field) || in_array((int) $field->id, $this->formIds, true);
    }

    /**
     * Ist das Feld in dieser Ansicht nur lesbar? Ein Pflichtfeld, das SAFT nicht selbst füllt, ist beim Anlegen einzugeben
     * und danach fest – sonst liesse sich in der Ansicht nichts anlegen.
     */
    public function readOnly(CustomTable $table, CustomField $field, bool $creating): bool
    {
        if ($this->allReadOnly) {
            return true;
        }

        if (! in_array((int) $field->id, $this->readOnlyIds, true)) {
            return false;
        }

        return ! ($creating && self::required($table, $field) && ! self::filledBySaft($table, $field));
    }

    /** Darf ein Schreibvorgang aus dieser Ansicht das Feld setzen? */
    public function writable(CustomTable $table, CustomField $field, bool $creating): bool
    {
        return $this->inForm($table, $field) && $this->readOnly($table, $field, $creating) === false;
    }

    /**
     * Felder aus $names, die ein Schreibvorgang aus dieser Ansicht nicht setzen darf (Namen ohne Feld der Tabelle, z. B.
     * Systemspalten, zählen nicht).
     *
     * @param  list<string>  $names
     * @return list<CustomField>
     */
    public function blocked(CustomTable $table, array $names, bool $creating): array
    {
        if (! $this->restricted()) {
            return [];
        }

        return $table->fields
            ->filter(fn (CustomField $field): bool => in_array($field->name, $names, true) && ! $this->writable($table, $field, $creating))
            ->values()
            ->all();
    }

    /**
     * Namen der Felder, die in dieser Ansicht nicht zu ändern sind (Sammeländerung, Import); leer ohne Einschränkung.
     *
     * @return list<string>
     */
    public function lockedNames(CustomTable $table, bool $creating): array
    {
        return array_map(static fn (CustomField $field): string => $field->name, $this->blocked($table, $table->fields->pluck('name')->all(), $creating));
    }

    /**
     * @return list<string>|null
     */
    public function columnNames(CustomTable $table): ?array
    {
        if ($this->columnIds === null) {
            return null;
        }

        return $table->fields->whereIn('id', $this->columnIds)->pluck('name')->values()->all();
    }

    /** Pflicht laut Designer bzw. laut Datenbank (angebundene Tabelle). */
    private static function required(CustomTable $table, CustomField $field): bool
    {
        return $table->isExternal() ? (bool) ($field->optionsArray()['db_required'] ?? false) : (bool) $field->is_required;
    }

    /** Füllt SAFT das Feld beim Anlegen selbst (Formel, Nummernkreis, Vorgabe, Übernahme, Regel)? */
    private static function filledBySaft(CustomTable $table, CustomField $field): bool
    {
        return in_array($field->type, [FieldType::Computed, FieldType::Number], true) || app(RecordChecker::class)->hasDefault($table, $field);
    }
}
