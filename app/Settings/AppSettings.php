<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Allgemeine Anwendungs-Einstellungen (Dialog "App-Einstellungen").
 * Sammelort für Einstellungen ohne eigenen fachlichen Platz.
 */
class AppSettings extends Settings
{
    /** Anzeigename (Branding). Getrennt von APP_NAME, aus dem Cookie-/Cache-Präfixe stammen. */
    public string $app_name;

    /** Eigenes Logo (B-126): Pfad auf dem privaten Speicher; null = SAFT-Logo (Safttropfen). */
    public ?string $logo_path;

    /** Eigenes Logo auch als Symbol im Browser-Tab (sonst bleibt der Safttropfen). */
    public bool $logo_as_favicon;

    /** Farbschema der Oberfläche für alle (App\Support\ColorScheme). */
    public string $color_scheme;

    /** KI-Assistent für Auswertungen eingeschaltet (zusätzlich AI_PROVIDER und Recht reports.assistant). */
    public bool $ai_assistant_enabled;

    /** Hilfe-Assistent eingeschaltet (zusätzlich KI-Anbieter und Recht help.assistant). */
    public bool $ai_help_enabled;

    /** Hilfe-Assistent kennt das Datenmodell (Tabellen und Felder, die die Person sehen darf) – nie Datensätze. */
    public bool $ai_help_schema;

    /** Werte von Auswahlfeldern an das Modell übertragen (bessere Filter, verrät aber Inhalte der Auswahl). */
    public bool $ai_send_choices;

    /** KI-Anbieter (anthropic, bedrock, vertex, none); null = config/ai.php bzw. .env. Gilt für alle Werte unten. */
    public ?string $ai_provider;

    public ?string $ai_model;

    public ?string $ai_effort;

    public ?string $ai_inference_geo;

    public ?string $ai_bedrock_region;

    public ?string $ai_vertex_project;

    public ?string $ai_vertex_location;

    /** Standard-Tageslimit je Person; einzelne Benutzer können ein eigenes haben (users.ai_daily_limit). */
    public ?int $ai_daily_limit;

    /** API-Schlüssel (Anthropic), verschlüsselt gespeichert; wird nie wieder angezeigt. */
    public ?string $ai_api_key;

    /**
     * Schwelle für kleine Anzahlen (B-215, ARCHITECTURE Nr. 61): Bei personenbezogenen Tabellen sieht ein KI-Modell
     * Anzahlen von 1 bis darunter nur als „weniger als n“; 0 = aus.
     */
    public int $ai_personal_threshold;

    /** Token-Budget je Sitzung des Assistenten (B-051 A1b, V11), Eingabe und Ausgabe zusammen; 0 = ohne Grenze. */
    public int $ai_session_token_budget;

    /** @var array<string, string> Modell je Assistent (B-128): Zweck (App\Ai\AiPurpose) => Modell; fehlt er, gilt ai_model */
    public array $ai_models;

    /** E-Mail-Versand (B-124, D3b): SMTP-Server; null = MAIL_* aus der .env. Mit Server gilt SMTP statt MAIL_MAILER. */
    public ?string $mail_host;

    public ?int $mail_port;

    /** tls (STARTTLS, meist Port 587), ssl (Port 465) oder none; null = automatisch. */
    public ?string $mail_encryption;

    public ?string $mail_username;

    /** SMTP-Passwort, verschlüsselt gespeichert; wird nie wieder angezeigt. */
    public ?string $mail_password;

    /** Absenderadresse (muss zur Domain des Mailservers passen – SPF/DKIM) und Absendername; null = .env bzw. Anzeigename. */
    public ?string $mail_from_address;

    public ?string $mail_from_name;

    /**
     * Sprachen (Nr. 36, I18N.md 4.1): aktive Sprachen der Installation aus den verfügbaren (config/locales.php),
     * nie leer; die Migration füllt sie einmalig mit de, en, fr, it. Eine neue Sprache eines Releases wird hier eingeschaltet.
     *
     * @var list<string>
     */
    public array $locales_active;

    /** Vorgabesprache: muss aktiv sein; in ihr sind Bezeichnungen Pflicht; letztes festes Glied der Rückfallkette. Startwert APP_LOCALE. */
    public string $locale_default;

    /** Zahlenformat in Dokumenten (PDF, DOCX): Region (z. B. „CH“: 1'234.50) oder null = wie die Sprache des Dokuments. */
    public ?string $document_number_region;

    /** Web-Cron (B-218): eingeschaltet gilt das Token von hier, sonst WEB_CRON_TOKEN aus der .env (App\Tasks\WebCronConfig). */
    public bool $web_cron_enabled;

    /** Token des Web-Cron, verschlüsselt gespeichert; nur beim Erzeugen einmal sichtbar. */
    public ?string $web_cron_token;

    /** Zeitbudget je Aufruf und Mindestabstand zweier Aufrufe in Sekunden; null = WEB_CRON_BUDGET bzw. WEB_CRON_MIN_INTERVAL. */
    public ?int $web_cron_budget;

    public ?int $web_cron_min_interval;

    /** Läufe (B-223): Stunden, nach denen eine wartende bzw. angehaltene Instanz verfällt; ein Lauf kann `limits.expire_hours` setzen. */
    public int $process_expire_hours;

    /** Läufe (B-223): Vom Ablauf erfährt zusätzlich zur startenden Person auch die Verwaltung der App. */
    public bool $process_expire_notify_managers;

    public static function encrypted(): array
    {
        return ['ai_api_key', 'mail_password', 'web_cron_token'];
    }

    public static function group(): string
    {
        return 'app';
    }
}
