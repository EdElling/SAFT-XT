<?php

declare(strict_types=1);

return [
    /*
    | Startwert der Vorgabesprache (App-Einstellung locale_default, gesetzt von der Settings-Migration 107) und
    | Rückfall, solange es die Einstellungen nicht gibt (Installation, migrate:fresh). Eigener Wert, denn
    | app()->setLocale() überschreibt zur Laufzeit config('app.locale'). Zur Laufzeit gilt AppLocale::default().
    */
    'default' => env('APP_LOCALE', 'de'),

    /*
    | Regionen für das Zahlenformat (persönliche Einstellung „Zahlenformat“ für die Anzeige, App-Einstellung
    | „Zahlenformat in Dokumenten“ für Dokumente): Die Variante der Sprache für diese Region (z. B. de_CH: 1'234.50);
    | die Einträge hier überschreiben die Schreibweisen der Sprache. CSV in der Schweiz: Excel erwartet den
    | Dezimalpunkt und das Semikolon. bcp47: DOCX-Sprache je Sprache in dieser Region (fehlt eine, gilt die der Sprache).
    | number_format: Schreibweise beim Import (en: 1234.50).
    */
    'regions' => [
        'CH' => [
            'csv_decimal' => '.',
            'csv_delimiter' => ';',
            'number_format' => 'en',
            'bcp47' => ['de' => 'de-CH', 'fr' => 'fr-CH', 'it' => 'it-CH'],
        ],
    ],

    /*
    | Verfügbare Sprachen (Architekturentscheidung Nr. 36). Eine neue Sprache braucht einen Eintrag hier und ihre
    | vollständigen Texte in lang/; welche davon eine Installation anbietet, ist die App-Einstellung locales_active.
    | label: Name in der eigenen Sprache (Umschalter, Reiter). english, ai_hint: Name und Hinweis für die KI
    | (Schreibweise, Anrede, Anführungszeichen wie in der Oberfläche; über AppLocale::aiLanguage in den Anweisungen aller Assistenten).
    | fallback: Kette vor der Vorgabesprache (AppLocale::chain). bcp47: DOCX-Sprache (Rechtschreibprüfung).
    | number_format: Schreibweise beim Import (de: 1.234,50; en: 1,234.50).
    | date, datetime und time: PHP-Formate für die Anzeige. xlsx_*: Excel-Formate der Export-Datei.
    | csv_*: Schreibweise im CSV-Export, passend zu dem, was Excel in dieser Sprache erwartet.
    */
    'available' => [
        'de' => [
            'label' => 'Deutsch',
            'english' => 'German',
            'ai_hint' => 'Swiss spelling: ss instead of ß; address the reader formally with "Sie"; names and quotations in „…“, never «…»',
            'fallback' => [],
            'bcp47' => 'de-DE',
            'number_format' => 'de',
            'date' => 'd.m.Y',
            'datetime' => 'd.m.Y H:i',
            'time' => 'H:i',
            'xlsx_date' => 'dd.mm.yyyy',
            'xlsx_datetime' => 'dd.mm.yyyy hh:mm',
            'csv_delimiter' => ';',
            'csv_decimal' => ',',
        ],
        'en' => [
            'label' => 'English',
            'english' => 'English',
            'ai_hint' => 'names and quotations in “…”',
            'fallback' => [],
            'bcp47' => 'en-GB',
            'number_format' => 'en',
            'date' => 'd/m/Y',
            'datetime' => 'd/m/Y H:i',
            'time' => 'H:i',
            'xlsx_date' => 'dd/mm/yyyy',
            'xlsx_datetime' => 'dd/mm/yyyy hh:mm',
            'csv_delimiter' => ',',
            'csv_decimal' => '.',
        ],
        'fr' => [
            'label' => 'Français',
            'english' => 'French',
            'ai_hint' => 'address the reader formally with "vous"; names and quotations in « … »',
            'fallback' => [],
            'bcp47' => 'fr-FR',
            'number_format' => 'de',
            'date' => 'd/m/Y',
            'datetime' => 'd/m/Y H:i',
            'time' => 'H:i',
            'xlsx_date' => 'dd/mm/yyyy',
            'xlsx_datetime' => 'dd/mm/yyyy hh:mm',
            'csv_delimiter' => ';',
            'csv_decimal' => ',',
        ],
        'it' => [
            'label' => 'Italiano',
            'english' => 'Italian',
            'ai_hint' => 'address the reader formally with "Lei"; names and quotations in «…»',
            'fallback' => [],
            'bcp47' => 'it-IT',
            'number_format' => 'de',
            'date' => 'd/m/Y',
            'datetime' => 'd/m/Y H:i',
            'time' => 'H:i',
            'xlsx_date' => 'dd/mm/yyyy',
            'xlsx_datetime' => 'dd/mm/yyyy hh:mm',
            'csv_delimiter' => ';',
            'csv_decimal' => ',',
        ],
    ],
];
