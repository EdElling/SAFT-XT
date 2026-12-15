<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Validation\RecordChecker;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DocumentTemplate;
use App\Models\Role;
use Closure;
use Illuminate\Support\Collection;

/** Tabellen, Felder und Rollen für die Auswahlen der Bausteine (B-261; vorher in RuleWhenThenForm). */
final class BlockTables
{
    /**
     * Tabellen des Table-Designers einer App, nach Bezeichnung (übersetzbar, darum in PHP sortiert).
     *
     * @return Collection<int, CustomTable>
     */
    public static function designerTables(int $appId): Collection
    {
        return CustomTable::query()->with('fields')->where('app_id', $appId)->get()
            ->reject(static fn (CustomTable $t): bool => $t->isExternal())
            ->sortBy(static fn (CustomTable $t): string => mb_strtolower((string) $t->label))
            ->values();
    }

    /** @return array<string, string> */
    public static function appTables(?int $appId): array
    {
        return $appId === null ? [] : self::designerTables($appId)->mapWithKeys(static fn (CustomTable $t): array => [$t->name => (string) $t->label])->all();
    }

    public static function table(?string $name): ?CustomTable
    {
        return $name === null || $name === '' ? null : app(CustomTableLookup::class)->byName($name)?->loadMissing('fields');
    }

    /** Tabelle des Table-Designers dieser App, sonst null. */
    public static function appTable(?int $appId, mixed $name): ?CustomTable
    {
        $table = is_string($name) ? self::table($name) : null;

        return $table !== null && ! $table->isExternal() && $table->app_id === $appId ? $table : null;
    }

    /**
     * @param  (Closure(CustomField): bool)|null  $filter
     * @return array<string, string>
     */
    public static function fieldOptions(?CustomTable $table, ?Closure $filter = null): array
    {
        return $table === null ? [] : $table->fields
            ->filter(static fn (CustomField $f): bool => $f->is_active && ($filter === null || $filter($f)))
            ->sortBy('sort_order')
            ->mapWithKeys(static fn (CustomField $f): array => [$f->name => $f->label.' ('.$f->name.')'])
            ->all();
    }

    /**
     * Verknüpfungen von $from auf $to.
     *
     * @return array<string, string>
     */
    public static function relations(?CustomTable $from, ?CustomTable $to): array
    {
        return $to === null ? [] : self::fieldOptions($from, static fn (CustomField $f): bool => $f->valueType() === FieldType::Relation && ($f->optionsArray()['table'] ?? null) === $to->name);
    }

    /**
     * Felder mit E-Mail-Adresse als Platzhalter => Bezeichnung (Abnahme P4.1): Textfelder mit der Prüfung „E-Mail“ oder
     * „mail“ im Namen, direkt und über eine Verknüpfung eine Stufe weit, z. B. {{kontaktperson.email}}.
     *
     * @return array<string, string>
     */
    public static function mailFields(?CustomTable $table): array
    {
        if ($table === null) {
            return [];
        }

        $isMail = static fn (CustomField $f): bool => $f->is_active && $f->valueType() === FieldType::String
            && ((bool) (((array) $f->validation_rules)['email'] ?? false) || str_contains(mb_strtolower($f->name), 'mail'));
        $options = [];

        foreach ($table->fields->sortBy('sort_order') as $field) {
            if ($isMail($field)) {
                $options['{{'.$field->name.'}}'] = (string) $field->label;
            } elseif ($field->is_active && $field->valueType() === FieldType::Relation && ($target = self::table($field->optionsArray()['table'] ?? null)) !== null) {
                foreach ($target->fields->sortBy('sort_order')->filter($isMail) as $mail) {
                    $options['{{'.$field->name.'.'.$mail->name.'}}'] = $field->label.' › '.$mail->label;
                }
            }
        }

        return $options;
    }

    /** @return array<string, string> Felder, die ein Schritt setzen kann */
    public static function writable(?CustomTable $table): array
    {
        return $table === null ? [] : collect(app(RecordChecker::class)->fields($table))
            ->mapWithKeys(static fn (CustomField $f): array => [$f->name => $f->label.' ('.$f->name.')'])
            ->all();
    }

    /** @return array<string, string> Aktive Dokumentvorlagen der App, Name => Name (B-142 P5.3a) */
    public static function templates(?int $appId): array
    {
        return $appId === null ? [] : DocumentTemplate::query()->where('app_id', $appId)->where('is_active', true)->orderBy('name')->pluck('name', 'name')->all();
    }

    /** @return array<string, string> */
    public static function roles(?int $appId): array
    {
        return $appId === null ? [] : Role::query()->where('app_id', $appId)->orderBy('name')->pluck('name', 'name')->all();
    }
}
