<?php

declare(strict_types=1);

namespace App\Ai;

use App\DynamicData\DataPermissions;
use App\Models\CustomTable;
use App\Models\User;
use App\Plugins\Context\SchemaExporter;
use App\Plugins\Context\SchemaMarkdown;
use App\Settings\AppSettings;

/**
 * Datenmodell einer App für die KI, wie die Person es sehen darf (Datenstufe 0, Nr. 55): Tabellen mit Leserecht, Felder
 * mit Typ und Beschreibung, Verknüpfungen; Werte von Auswahlfeldern nur mit der Einstellung „Werte von Auswahlfeldern
 * übertragen“ (Stufe 2). Nie Datensätze. Für Hilfe-Assistent und Assistent (Werkzeug `schema`).
 */
final class PersonSchema
{
    public function __construct(private readonly SchemaExporter $exporter, private readonly AppSettings $settings) {}

    /**
     * @param  list<string>|null  $only  nur diese Tabellen (Namen); null = alle
     * @return list<array<string, mixed>> Tabellen im Format von SchemaExporter
     */
    public function tables(User $user, ?int $appId, ?array $only = null): array
    {
        $inApp = $appId === null ? [] : CustomTable::query()->where('app_id', $appId)->pluck('name')->all();
        $tables = array_values(array_filter(
            $this->exporter->export()['tables'],
            static fn (array $t): bool => ($t['is_active'] ?? true) && in_array((string) $t['name'], $inApp, true)
                && ($only === null || in_array((string) $t['name'], $only, true))
                && $user->can(DataPermissions::name((string) $t['name'], 'view')),
        ));

        if ($this->settings->ai_send_choices) {
            return $tables;
        }

        foreach ($tables as &$table) {
            foreach ($table['fields'] as &$field) {
                if (($field['type'] ?? null) === 'select' && is_array($field['options'] ?? null)) {
                    unset($field['options']['options']);
                }
            }
            unset($field);
        }
        unset($table);

        return $tables;
    }

    /** @param  list<string>|null  $only */
    public function markdown(User $user, ?int $appId, ?array $only = null): string
    {
        $tables = $this->tables($user, $appId, $only);

        return $tables === [] ? '' : app(SchemaMarkdown::class)->tables(['tables' => $tables]);
    }
}
