<?php

declare(strict_types=1);

namespace App\Plugins\Api;

use App\Apps\CurrentApp;
use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteContext;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\WorkItems\WorkItemResource;
use App\Models\CustomTable;
use App\Models\User;
use App\Plugins\PluginRegistry;
use App\Plugins\SaftPlugin;
use App\Support\AppLocale;
use App\Support\Bell;
use App\Work\WorkService;
use Closure;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;

/**
 * Einstieg der Programmierschnittstelle für Plugins: Zugriff auf Tabellen des Table-Designers (und lesend auf
 * angebundene Tabellen) mit den Rechten, Prüfregeln und dem Änderungsprotokoll von SAFT.
 *
 *     Saft::table('lager_bestaende')->query()->where('artikel_id', $id)->get();
 *
 * @api
 */
final class Saft
{
    /** Gibt es die Tabelle (Table-Designer oder angebunden)? Für Hinweise statt Fehlern. */
    public static function hasTable(string $name): bool
    {
        return CustomTable::query()->where('name', $name)->exists();
    }

    /** @throws InvalidArgumentException wenn es die Tabelle nicht gibt */
    public static function table(string $name): DataTable
    {
        $table = CustomTable::query()->with('fields')->where('name', $name)->first()
            ?? throw new InvalidArgumentException("Tabelle „{$name}“ gibt es nicht.");

        return new DataTable($table);
    }

    /**
     * Ein installiertes Plugin, z. B. das eigene für missingDependencies().
     *
     * @throws InvalidArgumentException wenn es nicht installiert ist
     */
    public static function plugin(string $id): SaftPlugin
    {
        return app(PluginRegistry::class)->get($id);
    }

    /**
     * Benachrichtigung in die Glocke einer Person – sofort, ohne Queue-Worker (Filaments sendToDatabase() stellt sie in
     * die Warteschlange; SAFT läuft ohne Worker). Links auf die eigene Adresse werden als Pfad gespeichert (B-221).
     */
    public static function notify(User $user, Notification $notification): void
    {
        Bell::send($user, $notification);
    }

    /**
     * Mehrere Änderungen an Tabellen des Table-Designers als Einheit: alles oder nichts.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function transaction(Closure $callback): mixed
    {
        return app(RecordWriter::class)->batch($callback, WriteOptions::plugin());
    }

    /**
     * Wirkung nach aussen (E-Mail, Aufruf eines Dienstes) erst nach dem Commit des laufenden Schreibvorgangs – etwa aus
     * einem RecordSaved-Listener oder innerhalb von Saft::transaction() (seit API 1.10). Wird die Änderung
     * zurückgerollt, läuft der Callback nicht; ohne laufenden Schreibvorgang läuft er sofort.
     *
     * @param  Closure(): void  $callback
     */
    public static function afterCommit(Closure $callback): void
    {
        WriteContext::afterCommit($callback);
    }

    /**
     * Eine Arbeit starten (seit API 1.10): als die angemeldete Person in ihrer aktuellen App. Liefert die Adresse der
     * Arbeit – dorthin weiterleiten, dann treibt der Browser der Person sie voran und zeigt den Fortschritt; verlässt sie
     * die Seite, übernimmt der Scheduler.
     *
     * @param  string  $type  Kennung der Art (WorkType::key(), aus SaftPlugin::workTypes())
     * @param  array<string, mixed>  $parameters  JSON-fähig; kommen in prepare() und WorkStep::$parameters an
     *
     * @throws InvalidArgumentException wenn es die Art nicht gibt
     */
    public static function startWork(string $type, array $parameters = []): string
    {
        $user = auth()->user();
        $user = $user instanceof User ? $user : null;
        $item = app(WorkService::class)->start($type, $parameters, $user, app(CurrentApp::class)->id($user));

        return WorkItemResource::getUrl('view', ['record' => $item], panel: 'admin');
    }

    /**
     * Einen Befehl des Befehlskatalogs ausführen (seit API 1.15): als die angemeldete Person in ihrer aktuellen App, mit
     * ihren Tabellen- und Zeilenrechten. Liefert die vollständige Ausgabe nach dem Ausgabeschema des Befehls, z. B.
     *
     *     Saft::command('record.count', ['table' => 'rechnungen', 'where' => "status = 'offen'"])['count'];
     *     Saft::command('record.update', ['table' => 'rechnungen', 'id' => 7, 'values' => ['mahnstufe' => 1]], trial: true);
     *
     * Das Ausgabeschema (seit API 1.17) kennzeichnet je Eigenschaft die Datenstufe (`x-data-level`), Anzahlen von
     * Datensätzen (`x-count`) und Werte eines Felds (`x-field-value`); die Ausgabe nennt die Tabelle (`table`). SAFT
     * leitet daraus die Sicht für ein KI-Modell ab (ARCHITECTURE Nr. 53, 61); die Ausgabe hier ist immer vollständig.
     *
     * Lesend: `record.search`, `record.get`, `record.count`, `record.statistics`. Schreibend (seit API 1.16):
     * `record.create`, `record.update`, `record.delete`, `record.restore` über den RecordWriter mit Herkunft „plugin“, dazu
     * `notify` (Mitteilung in der Glocke, nach dem Commit). Seit API 1.18: `record.update_where` (feste Werte in allen
     * Datensätzen, die eine Bedingung erfüllen, höchstens `PROCESS_SET_MAX`) und `document.generate` (Dokument aus einer
     * Vorlage der aktuellen App, auf Wunsch im Dateifeld abgelegt). Seit API 1.19: `process.status` (Zustand, Zählungen und
     * Fehlercodes einer Instanz, Eingabe `instance` = UUID) und `process.pause` (laufende Instanz anhalten). Seit API 1.20:
     * `mail` (E-Mail an Personen, eine Rolle oder Adressen, nach dem Commit; App-Recht *E-Mails: versenden*) und
     * `document.generate` mit `send` (Dokument an die Adresse der Vorlage; *Dokumente: versenden*). Seit API 1.21:
     * `report.run` (Auswertung der aktuellen App ausführen, Ergebnis mit Datenstufe je Spalte, Karte „Auswertung“),
     * `file.attach` (Dateien aus dem Dateifeld eines anderen Datensatzes anhängen) und `file.detach` (hochgeladene Dateien
     * aus einem Dateifeld entfernen; die Rücknahme eines Laufs hängt sie wieder an). Seit API 1.22: `export.start` (Export
     * einer Tabelle als Arbeit, Datei in „Meine Arbeiten“), `import.start` (Import aus dem Dateifeld eines Datensatzes als
     * Arbeit, Prüfregeln laufen) und `work.start` (Arbeit einer Art, die `DescribesParameters` umsetzt, mit Parametern
     * nach ihrem Schema); die Ausgabe nennt die Arbeit (`work`) und ihren Zustand (`status`). Seit API 1.23:
     * `report.create` (Auswertung der aktuellen App als Kopie `from` oder mit ganzem Aufbau `definition`, geteilt nach
     * `shared`; App-Recht *Auswertungen: anlegen*), `report.update` und `report.delete` (nach den Rechten an der
     * Auswertung; Löschen lehnt ab, solange ein Menüeintrag oder ein aktiver Lauf bzw. Prozess sie braucht, Code
     * `commands.report_in_use`), `menu.create` und `menu.update` (Menüeinträge der App, App-Recht *Menüs: anlegen* bzw.
     * *bearbeiten*); Wirkung `structure`, Rücknahme `remove` (UndoMode::Remove) beim Anlegen, sonst keine.
     *
     * @param  string  $key  Schlüssel des Befehls, z. B. „record.search“
     * @param  array<string, mixed>  $input  Eingabe nach dem Eingabeschema des Befehls
     * @param  bool  $trial  Probelauf (seit API 1.16): schreibende Befehle wirklich ausführen und zurückrollen, Mitteilungen
     *                       nur zählen; die Ausgabe sagt, was geschähe
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException wenn es den Befehl nicht gibt
     * @throws BusinessRuleException bei ungültiger Eingabe (Code `commands.invalid_input`) oder Auswahl
     *                               (`commands.invalid_selection`), Prüfregeln (`commands.invalid_value`) und anderen
     *                               fachlichen Fehlern
     * @throws AuthorizationException ohne das Recht auf die Tabelle
     */
    public static function command(string $key, array $input = [], bool $trial = false): array
    {
        return app(CommandExecutor::class)->run($key, $input, CommandContext::person(CommandContext::ORIGIN_PLUGIN, $trial))->output;
    }

    /**
     * Aktive Sprachen der Installation (seit API 1.14), nie leer: die Sprachen, die Formulare und Auswahlen zeigen.
     * Texte je Sprache (Sprache => Text) dürfen weitere Sprachen enthalten; sie bleiben gespeichert.
     *
     * @return list<string> z. B. ['de', 'en', 'fr', 'it']
     */
    public static function locales(): array
    {
        return AppLocale::active();
    }

    /** Vorgabesprache der Installation (seit API 1.14); immer eine der aktiven Sprachen. */
    public static function defaultLocale(): string
    {
        return AppLocale::default();
    }

    /**
     * Rückfallkette einer Sprache (seit API 1.14): sie selbst, ihre Kette, die Vorgabesprache. Für eigene Texte und
     * Dateien je Sprache: die erste Sprache der Kette nehmen, in der es den Text gibt.
     *
     * @return list<string>
     */
    public static function localeChain(string $locale): array
    {
        return AppLocale::chain($locale);
    }
}
