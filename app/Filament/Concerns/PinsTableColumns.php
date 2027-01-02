<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Models\UserTableColumn;
use Filament\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * Die ersten Spalten einer Tabelle beim waagrechten Scrollen stehen lassen (B-257): Auswahl „Fixieren bis Spalte“ im
 * Spaltenmenü, je Person gespeichert wie Spaltenauswahl und Reihenfolge (RemembersTableColumns, gleicher Eintrag).
 * Gespeichert wird eine Anzahl, kein Spaltenname: Gezählt werden die sichtbaren Spalten von links.
 *
 * Der Server gibt nur die Anzahl aus (data-saft-pinned); Abstände und Grenzen (schmale Fenster, zu breite Spalten)
 * bestimmt das Skript in resources/views/filament/tables/pinned-columns-script.blade.php, die Darstellung PanelAppearance.
 *
 * Voraussetzung: RemembersTableColumns, und die Klasse benennt resetTableColumnManager() von Filament um in
 * filamentResetTableColumnManager().
 */
trait PinsTableColumns
{
    /** Anzahl der fixierten Spalten der Person; 0 = keine. */
    public function pinnedTableColumns(): int
    {
        $userId = Auth::id();

        return $userId === null ? 0 : UserTableColumn::pinnedFor((int) $userId, $this->tableColumnsPreferenceKey());
    }

    /** Aus dem Spaltenmenü, zusammen mit applyTableColumnManager(). */
    public function pinTableColumns(int $count): void
    {
        $userId = Auth::id();

        if ($userId !== null) {
            UserTableColumn::rememberPinned((int) $userId, $this->tableColumnsPreferenceKey(), $count);
        }
    }

    /** „Zurücksetzen“ im Spaltenmenü und „Ansicht zurücksetzen“: auch nichts mehr fixiert. */
    public function resetTableColumnManager(): void
    {
        $this->pinTableColumns(0);
        $this->filamentResetTableColumnManager();
    }

    protected function withPinnedColumns(Table $table): Table
    {
        return $table
            ->extraAttributes(fn (): array => ($pinned = $this->pinnedTableColumns()) === 0 ? [] : ['data-saft-pinned' => (string) $pinned], merge: true)
            // Filaments Knopf „Spalten anwenden“ unverändert, mit der Auswahl darüber.
            ->columnManagerApplyAction(fn (Action $action): Action => (clone $action)->view('filament.tables.pinned-columns-select', fn (): array => [
                'applyButton' => $action,
                'pinned' => $this->pinnedTableColumns(),
                'max' => UserTableColumn::MAX_PINNED,
            ]));
    }
}
