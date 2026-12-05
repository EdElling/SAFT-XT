<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Apps\AppPermissions;
use App\Apps\CurrentApp;
use App\Models\App;
use App\Models\User;
use Filament\Forms\Components\Select;

/**
 * Auswahl der App (B-107) für Tabellen, oberste Menügruppen, Rollen und Aufgaben. Beim Anlegen mit der aktuellen App
 * der Person vorbelegt (B-216), sonst mit der ersten angebotenen App; änderbar. Beim Bearbeiten gilt die App des
 * Datensatzes. Mit $permission (B-187 A1, Nr. 60) nur die Apps, in denen die Person das Recht hat; „keine App“ (bei
 * nicht verlangter Auswahl) nur mit dem Recht über ein Profil. Bleibt nur eine Wahl, steht sie fest. Massgeblich ist
 * die Prüfung beim Speichern (AppPermissions::authorizeStore).
 */
final class AppSelect
{
    /**
     * @param  string|null  $permission  Recht, in dessen Apps gewählt werden darf; endet es auf „.*“ (z. B. „tasks.*“),
     *                                   gilt beim Anlegen „.create“, beim Bearbeiten „.update“
     */
    public static function make(string $name = 'app_id', bool $required = true, ?string $permission = null): Select
    {
        $resolve = static fn (?string $operation): ?string => $permission !== null && str_ends_with($permission, '.*')
            ? substr($permission, 0, -1).($operation === 'create' ? 'create' : 'update')
            : $permission;

        return Select::make($name)
            ->label(__('apps.app'))
            ->helperText(__('apps.app_help'))
            ->options(static fn (?string $operation): array => self::options($resolve($operation)))
            ->default(static fn (?string $operation): ?int => self::defaultId($resolve($operation ?? 'create')))
            ->required($required)
            // „Keine App“ (Platzhalter) nur, wo sie erlaubt ist; bei genau einer App steht diese fest.
            ->selectablePlaceholder(static fn (Select $component, ?string $operation): bool => ! $component->isRequired() && self::allowsNoApp($resolve($operation)))
            // Natives Auswahlfeld wie bei der Menügruppe: wenige Einträge, keine Suche nötig.
            ->native()
            ->live();
    }

    /** Darf die Person Objekte ohne App anlegen (Recht über ein Profil)? Ohne $permission wie bisher ja. */
    public static function allowsNoApp(?string $permission): bool
    {
        $user = auth()->user();

        return $permission === null || ($user instanceof User && AppPermissions::can($user, $permission, null));
    }

    /**
     * Vorbelegung beim Anlegen: die aktuelle App der Titelleiste (bei „Ansicht als Rolle“ die der simulierten Rollen),
     * sonst die einzige App, sonst keine.
     */
    public static function defaultId(?string $permission = null): ?int
    {
        $apps = self::options($permission);
        $user = auth()->user();
        $current = $user instanceof User ? app(CurrentApp::class)->id($user) : null;

        return match (true) {
            $current !== null && array_key_exists($current, $apps) => $current,
            count($apps) === 1 || ($apps !== [] && ! self::allowsNoApp($permission)) => (int) array_key_first($apps),
            default => null,
        };
    }

    /**
     * Apps zur Auswahl; mit $permission nur die, in denen die Person das Recht hat.
     *
     * @return array<int, string>
     */
    public static function options(?string $permission = null): array
    {
        $user = auth()->user();
        $allowed = $permission === null ? null : ($user instanceof User ? AppPermissions::appIds($user, $permission) : []);

        return App::query()->orderBy('sort_order')->orderBy('id')
            ->when($allowed !== null, static fn ($query) => $query->whereKey($allowed))
            ->get()->mapWithKeys(static fn (App $app): array => [$app->id => (string) $app->name])->all();
    }

    /**
     * Technischer Name nach einem Wechsel der App: Präfix der bisherigen App durch das der neuen ersetzen (oder
     * entfernen), damit keine Tabelle mit dem Präfix einer anderen App entsteht. Der übrige Name bleibt.
     */
    public static function switchPrefix(?string $name, mixed $oldAppId, mixed $newAppId): ?string
    {
        if (blank($name)) {
            return $name;
        }

        $old = self::prefix($oldAppId);
        $new = self::prefix($newAppId);
        $base = $old !== '' && str_starts_with($name, $old) ? substr($name, strlen($old)) : $name;

        return $new !== '' && ! str_starts_with($base, $new) ? mb_substr($new.$base, 0, 63) : $base;
    }

    /** Präfix der App für einen Tabellennamen, z. B. „lager_“; leer ohne App oder Präfix. */
    public static function prefix(mixed $appId): string
    {
        return filled($appId) ? (App::query()->find((int) $appId)?->tablePrefix() ?? '') : '';
    }
}
