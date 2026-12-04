#!/usr/bin/env bash
#
# SAFT-Demo auf dem Strato-Webspace zurücksetzen, aktualisieren oder aus der Sicherung zurückholen.
# Hilfe: scripts/strato-demo-reset.sh (ohne Angaben) oder --help. Beschrieben in docs/manual/INSTALL_PRODUCTION.de.md,
# Abschnitt 12. Nur für Test- und Demo-Systeme: „neu“ und „restore“ leeren beide Datenbanken.
#
# Vor jeder Änderung sichert das Skript die Datenbank (db:backup, mit Dateien) und merkt sich Sicherung und Version in
# storage/backups/saft-demo-reset.state. „restore“ spielt diese Sicherung wieder ein und stellt die Version wieder her.
#
set -Eeuo pipefail

# Vorgabe: der SAFT-Ordner, in dem das Skript liegt (scripts/..), sonst ~/saft.
SCRIPT_PARENT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
if [ -f "$SCRIPT_PARENT/artisan" ]; then DEFAULT_SAFT_DIR="$SCRIPT_PARENT"; else DEFAULT_SAFT_DIR="$HOME/saft"; fi
SAFT_DIR="${SAFT_DIR:-$DEFAULT_SAFT_DIR}"

# Das Skript liegt im Repository, und --update, --main und restore wechseln mit git checkout die Version – dabei würde
# die laufende Datei ersetzt, und Bash liest Skripte stückweise. Darum läuft es aus einer Kopie weiter.
if [ -z "${SAFT_RESET_COPY:-}" ]; then
    copy="$(mktemp "${TMPDIR:-/tmp}/strato-demo-reset.XXXXXX")"
    cp "${BASH_SOURCE[0]}" "$copy"
    SAFT_RESET_COPY="$copy" SAFT_RESET_NAME="$0" SAFT_DIR="$SAFT_DIR" exec bash "$copy" "$@"
fi
trap 'rm -f "$SAFT_RESET_COPY"' EXIT
PHP="${PHP:-/opt/RZphp84/bin/php-cli}"
DEMO_SEEDERS="${DEMO_SEEDERS:-LagerDemoSeeder VertriebDemoSeeder GitarrenshopDemoSeeder MusikschuleDemoSeeder ForschungDemoSeeder}"
PLUGINS="${PLUGINS:-ch-pruefungen lager-tafel lager-umbuchung musikschule-planung}"

usage() {
    local name="${SAFT_RESET_NAME:-$0}"
    cat <<HILFE
SAFT-Demo auf dem Strato-Webspace zurücksetzen

Aufruf:
  $name <modus> [optionen]

Modus (genau einer):
  daten          Daten der installierten Demo-Apps auf den Auslieferungsstand zurücksetzen.
                 Benutzer, Rollen, Einstellungen und eigene Tabellen bleiben.
  neu            Alles neu aufsetzen: beide Datenbanken leeren, migrieren, Grundausstattung und Demos neu
                 einspielen, Plugins einschalten. Alles, was Besucher angelegt haben, ist danach weg.
  restore        Den Stand vor dem letzten Lauf dieses Skripts zurückholen: dessen Sicherung in beide
                 Datenbanken einspielen, die Dateien zurücklegen und die damalige Version auschecken.
                 Für den Fall, dass bei „daten“, „neu“ oder einem Update etwas schiefgegangen ist.

Optionen:
  --update       vorher auf das neueste Release (vX.Y.Z) wechseln, composer install, migrate, Caches
                 neu aufbauen – im Wartungsmodus, mit Sicherung
  --tag=vX.Y.Z   wie --update, aber auf dieses Release
  --main         wie --update, aber auf den letzten Commit von main (Entwicklungsstand)
  --file=NAME    nur mit restore: diese Sicherung aus storage/backups statt der des letzten Laufs
  -y, --yes      ohne Rückfrage (für einen Cronjob nur mit „daten“ empfohlen)
  -h, --help     diese Hilfe

Beispiele:
  $name daten                Demo-Daten zurücksetzen, Version bleibt
  $name daten --update       auf das neueste Release, dann Demo-Daten zurücksetzen
  $name neu --main           auf den letzten Commit von main, dann alles neu aufsetzen
  $name neu --tag=v0.12.0    auf v0.12.0, dann alles neu aufsetzen
  $name restore              Stand vor dem letzten Lauf zurückholen

Einstellbar über Umgebungsvariablen (aktueller Wert):
  SAFT_DIR       SAFT-Ordner, Vorgabe: der Ordner über scripts/ ($SAFT_DIR)
  PHP            Kommandozeilen-PHP ($PHP)
  DEMO_SEEDERS   Demos für „neu“, in dieser Reihenfolge
                 ($DEMO_SEEDERS)
  PLUGINS        Plugins, die „neu“ einschaltet
                 ($PLUGINS)

Beispiel: DEMO_SEEDERS="LagerDemoSeeder MusikschuleDemoSeeder" $name neu
HILFE
    exit "${1:-0}"
}

MODE=""
YES=false
UPDATE=false
TAG=""
MAIN=false
RESTORE_FILE=""

for arg in "$@"; do
    case "$arg" in
        daten|neu|restore) MODE="$arg" ;;
        -y|--yes) YES=true ;;
        --update) UPDATE=true ;;
        --tag=*) UPDATE=true; TAG="${arg#--tag=}" ;;
        --main) UPDATE=true; MAIN=true ;;
        --file=*) RESTORE_FILE="${arg#--file=}" ;;
        -h|--help) usage 0 ;;
        *) echo "Unbekannte Angabe: $arg" >&2; echo >&2; usage 1 ;;
    esac
done

# Ohne Modus (auch ganz ohne Angaben): Hilfe zeigen, nichts ausführen.
[ -n "$MODE" ] || usage 0

if [ "$MODE" = "restore" ] && $UPDATE; then
    echo "restore holt die Version der Sicherung zurück; --update, --tag und --main passen nicht dazu." >&2
    exit 1
fi
if [ -n "$RESTORE_FILE" ] && [ "$MODE" != "restore" ]; then
    echo "--file gilt nur mit restore." >&2
    exit 1
fi

cd "$SAFT_DIR"
[ -f artisan ] && [ -f .env ] || { echo "Kein SAFT-Ordner: $SAFT_DIR" >&2; exit 1; }
[ -x "$PHP" ] || { echo "Kommandozeilen-PHP nicht gefunden: $PHP" >&2; exit 1; }

artisan() { "$PHP" artisan "$@"; }

# Werte aus der .env nur zum Anzeigen und Prüfen (nicht ausführen).
envvalue() { grep -E "^$1=" .env | tail -n 1 | cut -d= -f2- | tr -d '"' || true; }

BACKUP_DIR="storage/backups"
STATE_FILE="storage/backups/saft-demo-reset.state"
APP_URL="$(envvalue APP_URL)"
APP_ENV="$(envvalue APP_ENV)"
MAIN_DB="$(envvalue MARIADB_DATABASE)"
DATA_DB="$(envvalue APP_DATA_SCHEMA)"
CURRENT="$(git describe --tags --always 2>/dev/null || echo '?')"

echo "SAFT-Ordner:   $SAFT_DIR"
echo "Adresse:       ${APP_URL:-?}  (APP_ENV=${APP_ENV:-?})"
echo "Datenbanken:   ${MAIN_DB:-?} (Haupt), ${DATA_DB:-?} (App-Daten)"
echo "Version:       $CURRENT"

if [ "$MODE" != "daten" ] && { [ -z "$MAIN_DB" ] || [ -z "$DATA_DB" ]; }; then
    echo "MARIADB_DATABASE oder APP_DATA_SCHEMA fehlt in der .env – Abbruch." >&2
    exit 1
fi

# Geänderte Dateien unter Versionskontrolle würden beim Wechsel der Version überschrieben oder blockieren ihn.
require_clean_checkout() {
    git diff --quiet && git diff --cached --quiet || { echo "Im SAFT-Ordner sind Dateien geändert (git status) – Abbruch." >&2; exit 1; }
    [ -f composer.phar ] || { echo "composer.phar fehlt in $SAFT_DIR – siehe INSTALL_PRODUCTION, Abschnitt 12." >&2; exit 1; }
}

# --- Ziel bestimmen ------------------------------------------------------------------------------------------------

if $UPDATE; then
    require_clean_checkout
    git fetch --tags --quiet origin
    if $MAIN; then
        [ -z "$TAG" ] || { echo "--main und --tag schliessen sich aus." >&2; exit 1; }
        git fetch --quiet origin main
        # Fester Commit statt Ast: der Server bleibt wie bei einem Tag „detached“, ein späteres --update wechselt zurück.
        TARGET="$(git rev-parse FETCH_HEAD)"
        TARGET_LABEL="main $(git log -1 --format='%h %cd – %s' --date=format:'%d.%m.%Y %H:%M' "$TARGET")"
    else
        # Nur Release-Tags vX.Y.Z, keine Vorabversionen; die höchste Versionsnummer gewinnt.
        TAG="${TAG:-$(git tag --list 'v*' --sort=-v:refname | grep -E '^v[0-9]+\.[0-9]+\.[0-9]+$' | head -n 1)}"
        [ -n "$TAG" ] && git rev-parse -q --verify "refs/tags/$TAG" >/dev/null || { echo "Release-Tag nicht gefunden: ${TAG:-?}" >&2; exit 1; }
        TARGET="$TAG"
        TARGET_LABEL="$TAG"
    fi
    echo "Update:        $CURRENT → $TARGET_LABEL"
fi

if [ "$MODE" = "restore" ]; then
    STATE_BACKUP=""
    STATE_COMMIT=""
    STATE_LABEL=""
    if [ -f "$STATE_FILE" ]; then
        STATE_BACKUP="$(grep -E '^BACKUP=' "$STATE_FILE" | cut -d= -f2- || true)"
        STATE_COMMIT="$(grep -E '^COMMIT=' "$STATE_FILE" | cut -d= -f2- || true)"
        STATE_LABEL="$(grep -E '^LABEL=' "$STATE_FILE" | cut -d= -f2- || true)"
        echo "Letzter Lauf:  $(grep -E '^STARTED=' "$STATE_FILE" | cut -d= -f2- || true), $(grep -E '^MODE=' "$STATE_FILE" | cut -d= -f2- || true), vorher $STATE_LABEL"
    fi

    if [ -n "$RESTORE_FILE" ]; then
        RESTORE_PATH="$BACKUP_DIR/$(basename "$RESTORE_FILE")"
        STATE_COMMIT=""   # selbst gewählte Sicherung: die Version bleibt, wie sie ist
    elif [ -n "$STATE_BACKUP" ]; then
        RESTORE_PATH="$BACKUP_DIR/$STATE_BACKUP"
    else
        # Ohne Merkzettel: die neueste Vollsicherung (nicht die App-Sicherungen in storage/backups/apps).
        RESTORE_PATH="$(ls -1t "$BACKUP_DIR"/*.sql 2>/dev/null | head -n 1 || true)"
        echo "Kein Merkzettel eines früheren Laufs – nehme die neueste Sicherung."
    fi

    [ -n "$RESTORE_PATH" ] && [ -f "$RESTORE_PATH" ] || { echo "Sicherung nicht gefunden: ${RESTORE_PATH:-$BACKUP_DIR/*.sql}" >&2; exit 1; }
    head -c 40 "$RESTORE_PATH" | grep -q '^-- SAFT SQL dump (PHP)' || { echo "Keine PHP-Sicherung (DB_BACKUP_METHOD=php): $RESTORE_PATH" >&2; exit 1; }
    RESTORE_FILES="${RESTORE_PATH%.sql}_files.zip"

    echo "Sicherung:     $RESTORE_PATH ($(du -h "$RESTORE_PATH" | cut -f1), $(date -r "$RESTORE_PATH" '+%d.%m.%Y %H:%M'))"
    if [ -f "$RESTORE_FILES" ]; then echo "Dateien:       $RESTORE_FILES"; else echo "Dateien:       keine ZIP-Datei zur Sicherung"; fi

    if [ -n "$STATE_COMMIT" ] && [ "$STATE_COMMIT" != "$(git rev-parse HEAD)" ]; then
        require_clean_checkout
        echo "Version:       $CURRENT → $STATE_LABEL (Stand der Sicherung)"
    else
        STATE_COMMIT=""
    fi
fi

echo "Modus:         $MODE"
echo

# --- Rückfrage -------------------------------------------------------------------------------------------------------

if ! $YES; then
    case "$MODE" in
        neu)
            echo "ACHTUNG: Beide Datenbanken werden geleert. Alle Benutzer ausser dem Administrator aus ADMIN_*,"
            echo "alle eigenen Tabellen, Auswertungen und Einstellungen gehen verloren (eine Sicherung wird vorher erstellt)." ;;
        restore)
            echo "ACHTUNG: Beide Datenbanken werden geleert und aus der Sicherung oben neu gefüllt. Alles, was seit dieser"
            echo "Sicherung geändert wurde, geht verloren (vom aktuellen Stand wird vorher, wenn möglich, eine Sicherung erstellt)." ;;
        *)
            echo "Die Daten der installierten Demo-Apps werden auf den Auslieferungsstand zurückgesetzt (mit Sicherung)." ;;
    esac
    if $UPDATE; then echo "Vorher wird auf $TARGET_LABEL aktualisiert (Wartungsmodus, Sicherung, composer install, migrate)."; fi
    if $MAIN; then echo "Hinweis: main ist der Entwicklungsstand – Migrationen und Funktionen sind noch nicht als Release geprüft."; fi
    read -r -p "Zum Fortfahren den Namen der Haupt-Datenbank eingeben (${MAIN_DB:-?}): " answer
    [ "$answer" = "$MAIN_DB" ] || { echo "Abgebrochen."; exit 1; }
fi

SELF="${SAFT_RESET_NAME:-$0}"
FAILED='echo; echo "FEHLER – SAFT bleibt im Wartungsmodus. Den Stand vor dem Lauf holt \"$SELF restore\" zurück; sonst nach der Korrektur \"$PHP artisan up\"." >&2'

# Beide Datenbanken leeren. Zerstörende Befehle sind in APP_ENV=production gesperrt; ohne Konfigurations-Cache gilt die
# Übersteuerung nur für den einen Aufruf (mit Cache würde APP_ENV=production aus dem Cache gelten). Die App-Daten-Datenbank
# tabellenweise: migrate:fresh würde sie als Ganzes löschen, und der Strato-Benutzer darf sie nicht neu anlegen. Ihr Name
# muss mit APP_DATA_SCHEMA übereinstimmen, sonst bricht der Befehl ab.
wipe_databases() {
    artisan config:clear
    APP_ENV=local "$PHP" artisan db:wipe --force
    EXPECTED="$DATA_DB" artisan tinker --execute='
        $db = config("dynamic_data.namespace");
        if ($db !== getenv("EXPECTED")) { fwrite(STDERR, "App-Daten-Datenbank ist $db, erwartet ".getenv("EXPECTED").PHP_EOL); exit(1); }
        $c = DB::connection("app_data");
        $c->statement("SET FOREIGN_KEY_CHECKS=0");
        $n = 0;
        foreach ($c->table("information_schema.tables")->where("table_schema", $db)->pluck("table_name") as $t) { $c->statement("DROP TABLE IF EXISTS `$db`.`$t`"); $n++; }
        $c->statement("SET FOREIGN_KEY_CHECKS=1");
        echo "$n Tabellen in $db gelöscht", PHP_EOL;
    '
}

# --- restore ---------------------------------------------------------------------------------------------------------

if [ "$MODE" = "restore" ]; then
    trap "$FAILED" ERR
    artisan down || true
    # Den kaputten Stand wenn möglich noch sichern (kann scheitern, wenn die Datenbank halb leer ist).
    artisan db:backup || echo "Hinweis: Sicherung des aktuellen Stands nicht möglich – weiter mit dem Zurückholen."

    if [ -n "$STATE_COMMIT" ]; then
        git -c advice.detachedHead=false checkout --quiet --detach "$STATE_COMMIT"
        "$PHP" composer.phar install --optimize-autoloader --no-interaction
    fi

    wipe_databases

    # Die PHP-Sicherung (App\Database\SqlDumper) enthält beide Datenbanken nacheinander, je mit „USE `name`“. Bei Strato
    # liegen sie auf verschiedenen Servern mit eigenen Benutzern, darum spielt PHP sie über die beiden Verbindungen von
    # SAFT ein statt über den mysql-Client. Anweisungen enden mit „;“ am Zeilenende: Werte schreibt der Dumper mit
    # PDO::quote, das Zeilenumbrüche maskiert – ein Wert reicht also nie über eine Zeile.
    RESTORE_PATH="$PWD/$RESTORE_PATH" artisan tinker --execute='
        $file = getenv("RESTORE_PATH");
        $connections = [
            (string) config("database.connections.".config("database.default").".database") => DB::connection(),
            (string) config("dynamic_data.namespace") => DB::connection((string) config("dynamic_data.connection")),
        ];
        foreach ($connections as $c) { $c->unprepared("SET FOREIGN_KEY_CHECKS=0"); $c->unprepared("SET UNIQUE_CHECKS=0"); }
        $handle = fopen($file, "rb");
        $current = null; $sql = ""; $count = 0;
        while (($line = fgets($handle)) !== false) {
            if ($sql === "" && (str_starts_with($line, "-- ") || trim($line) === "")) { continue; }
            $sql .= $line;
            if (! str_ends_with(rtrim($line), ";")) { continue; }
            $statement = trim($sql); $sql = "";
            if (preg_match("/^USE `((?:[^`]|``)+)`;$/", $statement, $m) === 1) {
                $name = str_replace("``", "`", $m[1]);
                if (! isset($connections[$name])) { fwrite(STDERR, "Datenbank $name aus der Sicherung passt nicht zur .env (".implode(", ", array_keys($connections)).")".PHP_EOL); exit(1); }
                // Auch auf der Verbindung wählen: DROP/CREATE/INSERT nennen die Tabelle ohne Datenbank.
                $current = $connections[$name]; $current->unprepared("USE `".str_replace("`", "``", $name)."`"); echo "Datenbank $name …", PHP_EOL;
                continue;
            }
            if (preg_match("/^(CREATE DATABASE|SET |\\/\\*!)/i", $statement) === 1) { continue; }
            if ($current === null) { fwrite(STDERR, "Anweisung vor USE: ".substr($statement, 0, 80).PHP_EOL); exit(1); }
            $current->unprepared($statement);
            $count++;
        }
        fclose($handle);
        if (trim($sql) !== "") { fwrite(STDERR, "Sicherung endet mitten in einer Anweisung – unvollständig?".PHP_EOL); exit(1); }
        foreach ($connections as $c) { $c->unprepared("SET UNIQUE_CHECKS=1"); $c->unprepared("SET FOREIGN_KEY_CHECKS=1"); }
        echo "$count Anweisungen eingespielt.", PHP_EOL;
    '

    if [ -f "$RESTORE_FILES" ]; then
        RESTORE_FILES="$PWD/$RESTORE_FILES" artisan tinker --execute='
            $zip = new ZipArchive;
            if ($zip->open(getenv("RESTORE_FILES")) !== true || ! $zip->extractTo(storage_path("app/private"))) { fwrite(STDERR, "ZIP mit den Dateien lässt sich nicht entpacken.".PHP_EOL); exit(1); }
            echo $zip->numFiles, " Dateien zurückgelegt.", PHP_EOL;
            $zip->close();
        '
    fi

    artisan optimize
    artisan filament:optimize
    artisan cache:clear
    artisan up
    trap - ERR
    echo
    echo "Fertig: Stand der Sicherung $(basename "$RESTORE_PATH") zurückgeholt (Version $(git describe --tags --always))."
    exit 0
fi

# --- daten / neu: Sicherung und Merkzettel für restore ------------------------------------------------------------

trap "$FAILED" ERR
artisan down
artisan db:backup
BACKUP_FILE="$(ls -1t "$BACKUP_DIR"/*.sql | head -n 1)"
{
    echo "STARTED=$(date '+%d.%m.%Y %H:%M')"
    if $UPDATE; then echo "MODE=$MODE → $TARGET_LABEL"; else echo "MODE=$MODE"; fi
    echo "COMMIT=$(git rev-parse HEAD)"
    echo "LABEL=$CURRENT"
    echo "BACKUP=$(basename "$BACKUP_FILE")"
} > "$STATE_FILE"
echo "Sicherung für restore: $BACKUP_FILE"

if $UPDATE; then
    git -c advice.detachedHead=false checkout --quiet --detach "$TARGET"
    "$PHP" composer.phar install --optimize-autoloader --no-interaction
    artisan migrate --force
    artisan optimize
    artisan filament:optimize
    echo "Aktualisiert auf $(git describe --tags --always)."
    echo
fi

if [ "$MODE" = "daten" ]; then
    # Dieselbe Logik wie die geplante Aufgabe „App-Daten zurücksetzen“ (DemoResetTask): Demos in der richtigen
    # Reihenfolge, abhängige Demos (Vertrieb) mit. Gesichert ist schon oben. DEMO_RESET nur für diesen Aufruf.
    artisan tinker --execute='
        config(["saft.demo_reset" => true]);
        $task = app(\App\Tasks\Types\DemoResetTask::class);
        $result = $task->run(["demos" => array_keys(\App\Tasks\Types\DemoResetTask::DEMOS), "backup" => false]);
        echo $result->message, PHP_EOL;
    '
    artisan cache:clear
    artisan up
    trap - ERR
    echo
    echo "Fertig: Demo-Daten zurückgesetzt."
    exit 0
fi

# --- neu -------------------------------------------------------------------------------------------------------------

wipe_databases
artisan migrate --force
artisan db:seed --force

for seeder in $DEMO_SEEDERS; do
    echo "== $seeder"
    artisan db:seed --class="$seeder" --force
done

for plugin in $PLUGINS; do
    artisan saft:plugins --enable="$plugin"
done

artisan optimize
artisan filament:optimize
artisan up

trap - ERR
echo
echo "Fertig: Demo neu aufgesetzt. Anmelden mit ADMIN_EMAIL/ADMIN_PASSWORD aus der .env."
echo "Hinweis: Die geplanten Aufgaben (z. B. „App-Daten zurücksetzen“ um 04:00) sind wieder im Auslieferungszustand – bei"
echo "Bedarf unter Administration › Betrieb › Geplante Aufgaben einschalten."
