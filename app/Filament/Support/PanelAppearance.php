<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Http\Controllers\ThemeController;
use App\Models\User;
use App\Settings\AppSettings;
use App\Support\ColorScheme;
use App\Support\HighContrast;
use Filament\Support\Facades\FilamentColor;
use Throwable;

/**
 * Darstellung des Panels: Farbschema aus den App-Einstellungen (für alle), eigene Stile und
 * der persönliche Kontrastmodus.
 *
 * Hoher Kontrast verschiebt die mittleren Abstufungen aller Filament-Farben (Grau, Hauptfarbe,
 * Erfolg, Warnung …) zur Gegenseite des Hintergrunds – im hellen Modus dunkler, im dunklen heller –
 * und verstärkt Rahmen, Fokus, Links und die Markierung der ausgewählten Zeile.
 */
final class PanelAppearance
{
    /** Hell: Abstufung => dunklere Abstufung, deren Wert sie im Kontrastmodus annimmt. */
    private const array LIGHT_SHIFT = [400 => 600, 500 => 700, 600 => 800, 700 => 900, 800 => 950];

    /** Dunkel: Abstufung => hellere Abstufung. */
    private const array DARK_SHIFT = [500 => 300, 400 => 200, 300 => 100, 200 => 50];

    public static function scheme(): ColorScheme
    {
        try {
            return ColorScheme::tryFrom(app(AppSettings::class)->color_scheme) ?? ColorScheme::Indigo;
        } catch (Throwable) {
            // Neuinstallation vor „migrate“: Vorgabe.
            return ColorScheme::Indigo;
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function colors(): array
    {
        return ['primary' => self::scheme()->palette()];
    }

    public static function highContrast(): HighContrast
    {
        $user = auth()->user();

        return HighContrast::fromStored($user instanceof User ? $user->high_contrast : null);
    }

    /** Setzt die Kontrastklasse am html-Element, bevor die Seite gezeichnet wird. */
    public static function headScript(): string
    {
        $class = self::highContrast()->cssClass();
        $add = $class === null ? '' : "c.add('{$class}');";

        return "<script>(function(){var c=document.documentElement.classList;c.remove('saft-hc','saft-hc-auto');{$add}})();</script>";
    }

    /**
     * Hell/Dunkel/System des angemeldeten Benutzers – vor Filaments eigenem Skript, das den Wert aus dem Browser
     * liest (sonst erbte der nächste Benutzer im selben Browser die Wahl). Ohne eigene Wahl: System. Beim
     * Umschalten im Benutzermenü (Filament-Ereignis „theme-changed“) wird die Wahl beim Konto gespeichert.
     */
    public static function themeScript(): string
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return '';
        }

        $theme = in_array($user->theme, ThemeController::THEMES, true) ? $user->theme : 'system';
        $url = json_encode(route('my-theme'), JSON_UNESCAPED_SLASHES);
        $token = json_encode(csrf_token());

        // Filaments Umschalter meldet „theme-changed“ auch beim Laden jeder Seite; gespeichert wird nur eine echte
        // Änderung (sonst überschreibt eine noch laufende Seite einen gerade gewählten Wert).
        return '<script>(function(){'
            ."var current='{$theme}';"
            ."localStorage.setItem('filament:theme:mode',current);"
            ."window.addEventListener('theme-changed',function(e){"
            .'if(e.detail===current){return;}current=e.detail;'
            ."fetch({$url},{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':{$token}},body:JSON.stringify({theme:e.detail})});"
            .'});})();</script>';
    }

    /**
     * Untermenüs ohne eigene Seite (Container) per Klick auf- und zuklappen wie Hauptgruppen; der Zustand bleibt im
     * Browser (localStorage). Ohne gespeicherten Zustand ist offen, was die aktuelle Seite enthält (CSS :has).
     */
    public static function submenuScript(): string
    {
        return '<script>(function(){'
            ."var sel='.fi-sidebar-item:not(.fi-sidebar-item-has-url)';"
            ."function key(li){var l=li.querySelector(':scope > .fi-sidebar-item-btn .saft-submenu-label');return 'saft.submenu.'+(l?l.textContent.trim():'');}"
            .'function apply(){document.querySelectorAll(sel).forEach(function(li){'
            ."if(!li.querySelector(':scope > .fi-sidebar-sub-group-items')){return;}"
            .'var v=null;try{v=localStorage.getItem(key(li));}catch(e){}'
            ."li.classList.toggle('saft-open',v==='1');li.classList.toggle('saft-closed',v==='0');});}"
            ."document.addEventListener('click',function(e){"
            ."var btn=e.target.closest(sel+' > .fi-sidebar-item-btn');if(!btn){return;}"
            ."var li=btn.parentElement;if(!li.querySelector(':scope > .fi-sidebar-sub-group-items')){return;}"
            .'e.preventDefault();e.stopPropagation();'
            ."var open=getComputedStyle(li.querySelector(':scope > .fi-sidebar-sub-group-items')).display!=='none';"
            ."li.classList.toggle('saft-open',!open);li.classList.toggle('saft-closed',open);"
            ."try{localStorage.setItem(key(li),open?'0':'1');}catch(e){}},true);"
            ."document.addEventListener('DOMContentLoaded',apply);document.addEventListener('livewire:navigated',apply);apply();"
            .'})();</script>';
    }

    public static function styles(): string
    {
        $highlight = self::scheme()->highlight() ?? 'var(--primary-500)';

        return '<style>'
            .":root{--saft-highlight:{$highlight}}"
            // Herkunft aus einem Plugin (PluginOrigin): kleines Etikett unter dem Seitentitel bzw. unter einer Kachel.
            .'.saft-plugin-origin{margin-top:.25rem}.saft-plugin-origin-card{text-align:end}'
            .'.saft-plugin-origin-badge{display:inline-flex;align-items:center;gap:.25rem;font-size:.75rem;line-height:1rem;'
            .'padding:.125rem .5rem;border-radius:9999px;color:var(--gray-600);background:var(--gray-100)}'
            .'.dark .saft-plugin-origin-badge{color:var(--gray-300);background:color-mix(in oklab,var(--gray-700) 60%,transparent)}'
            .'a.saft-plugin-origin-badge:hover{color:var(--primary-600)}.dark a.saft-plugin-origin-badge:hover{color:var(--primary-400)}'
            .'.saft-plugin-origin-icon{width:.875rem;height:.875rem;flex-shrink:0}'
            // Seite „Automatisierung“ und Dashboard (B-273 W3): Kacheln der Läufe und Prozesse in einem Raster.
            .'.saft-automation-grid{display:grid;gap:1rem;grid-template-columns:repeat(auto-fill,minmax(16rem,1fr))}'
            .'.saft-automation-tile{display:flex;flex-direction:column;gap:.5rem;padding:1rem;border-radius:.75rem;'
            .'background:var(--color-white,#fff);box-shadow:0 1px 2px rgb(0 0 0 / .05);border:1px solid var(--gray-200)}'
            .'.dark .saft-automation-tile{background:var(--gray-900);border-color:color-mix(in oklab,var(--gray-50) 10%,transparent)}'
            .'.saft-automation-tile-inactive{opacity:.6;border-style:dashed}'
            .'.saft-automation-tile-head{display:flex;justify-content:space-between;gap:.5rem;align-items:flex-start}'
            .'.saft-automation-tile-name{font-weight:600}.saft-automation-tile-meta{font-size:.875rem;color:var(--gray-500)}'
            .'.saft-automation-tile-desc{font-size:.875rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}'
            .'.saft-automation-tile-foot{margin-top:auto;display:flex;gap:.5rem;align-items:center;flex-wrap:wrap}'
            .'.saft-automation-heading{font-weight:600;margin:1.25rem 0 .5rem}.saft-automation-heading:first-child{margin-top:0}'
            .'.saft-automation-list{display:flex;flex-direction:column;gap:.25rem;font-size:.875rem}'
            // Prüfregeln aus Plugins in der Auswahl „Weitere Prüfungen“: Symbol, Regel, Plugin (grau).
            .'.saft-plugin-option{display:inline-flex;align-items:center;gap:.3rem}'
            .'.saft-plugin-option-source{opacity:.65;font-size:.85em}'
            // Datentabellen: schmal „Details“ im Slider, breit direkt Bearbeiten/Löschen (DynamicRecordActions::rowActions).
            .'.saft-desktop-only{display:none!important}'
            .'@media (min-width:768px){.saft-mobile-only{display:none!important}.saft-desktop-only{display:inline-flex!important}}'
            // Gesperrte Symbol-Knöpfe in Tabellenzeilen deutlich blasser als aktive (Filament: 70 %).
            .'.fi-ta-row :is(.fi-icon-btn.fi-disabled,.fi-icon-btn[disabled]):not(.fi-force-enabled){opacity:.5}'
            // Inline-Beschriftungen immer auf Höhe des Eingabefelds, nie mittig über Feld und Erläuterung (Filament richtet
            // Texteingaben sonst anders aus als Auswahlfelder).
            .'@media (min-width:640px){.fi-fo-field.fi-fo-field-has-inline-label>.fi-fo-field-label-col'
            .'{align-items:start!important;align-content:start!important;padding-top:.375rem!important}}'
            // Systemprotokoll: Meldungen höchstens etwa 60 Zeichen breit, auch lange Wörter (Pfade) umbrechen.
            .'.saft-log-message{max-width:40rem;overflow-wrap:anywhere}'
            // Reiter über Listen (z. B. App-Reiter, HasAppTabs) links bündig wie Titel und Tabelle, nur so breit wie nötig.
            .'.fi-resource-list-records-page .fi-tabs:not(.fi-contained){margin-inline:0;width:fit-content}'
            // Untermenüs in der Seitenleiste: Pfeil rechts, nach unten gedreht, wenn offen (MenuNavigationBuilder).
            .'.fi-sidebar-item-label:has(> .saft-submenu-chevron){display:flex;align-items:center;justify-content:space-between;gap:.5rem}'
            .'.saft-submenu-chevron{width:1rem;height:1rem;flex-shrink:0;opacity:.55;transition:transform .15s ease}'
            .':is(.fi-sidebar-item.fi-active,.fi-sidebar-item.fi-sidebar-item-has-active-child-items) > .fi-sidebar-item-btn .saft-submenu-chevron{transform:rotate(90deg)}'
            // Untermenüs ohne eigene Seite: zu, ausser sie enthalten die aktuelle Seite oder wurden geöffnet (submenuScript).
            .'.fi-sidebar-item:not(.fi-sidebar-item-has-url) > .fi-sidebar-item-btn{cursor:pointer}'
            .'.fi-sidebar-item:not(.fi-sidebar-item-has-url):not(.saft-open):not(:has(.fi-active)) > .fi-sidebar-sub-group-items,'
            .'.fi-sidebar-item.saft-closed > .fi-sidebar-sub-group-items{display:none}'
            .'.fi-sidebar-item:not(.fi-sidebar-item-has-url):not(.saft-open):not(:has(.fi-active)) > .fi-sidebar-item-btn .saft-submenu-chevron,'
            .'.fi-sidebar-item.saft-closed > .fi-sidebar-item-btn .saft-submenu-chevron{transform:none}'
            .'.fi-sidebar-item.saft-open > .fi-sidebar-item-btn .saft-submenu-chevron{transform:rotate(90deg)}'
            // Dateien in Listen und Details (B-021): Vorschaubilder, Symbol mit Namen.
            .'.saft-file-list{display:inline-flex;flex-wrap:wrap;align-items:center;gap:.375rem}'
            .'.saft-file-thumb{height:2.25rem;width:2.25rem;object-fit:cover;border-radius:.25rem;border:1px solid var(--gray-200)}'
            .'.dark .saft-file-thumb{border-color:var(--gray-700)}'
            .'.saft-file-link{display:inline-flex;align-items:center;gap:.25rem;color:var(--primary-600)}.dark .saft-file-link{color:var(--primary-400)}'
            .'.saft-file-link:hover{text-decoration:underline}.saft-file-icon{width:1rem;height:1rem;flex-shrink:0}'
            // URL (B-254): Link in Details und Auswertungen; in Listen höchstens so breit, dass fixierte Spalten Platz lassen.
            .'.saft-url-link{color:var(--primary-600);text-decoration:underline;text-underline-offset:2px}.dark .saft-url-link{color:var(--primary-400)}'
            .'.saft-url-cell{max-width:min(24rem,50vw)}.saft-url-cell .fi-ta-text-item{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
            .'.fi-ta-col-has-column-url:is(:hover,:focus-visible) .saft-url-cell{text-decoration:underline}'
            // Lange Adressen ohne Trennstelle brechen im Tooltip um, statt aus dem Kasten und der Seite zu laufen.
            .'.tippy-content{overflow-wrap:anywhere}'
            .'.saft-url-record{display:inline-block;width:1rem;height:1rem;vertical-align:-.15em;color:var(--gray-500)}'
            .'.saft-app-switcher{display:inline-flex;align-items:center;gap:.5rem;padding:.375rem .625rem;border-radius:.5rem;font-size:.875rem;font-weight:600;color:var(--gray-700);border:1px solid var(--gray-200);background:#fff;max-width:24rem}'
            .'.dark .saft-app-switcher{color:var(--gray-200);border-color:var(--gray-700);background:var(--gray-900)}'
            .'.saft-app-switcher:hover{background:var(--gray-50)}.dark .saft-app-switcher:hover{background:var(--gray-800)}'
            .'.saft-app-switcher-icon{width:1.25rem;height:1.25rem;color:var(--primary-600);flex-shrink:0}.saft-app-switcher-chevron{width:1rem;height:1rem;color:var(--gray-400);flex-shrink:0}'
            .'.saft-app-switcher-name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
            // Menü so breit wie der längste App-Name: höchstens 28 rem über Filaments Breitenstufe „md“ (seine Grenze steht
            // mit !important in einer CSS-Ebene, eigene Regeln kommen dagegen nicht an), mindestens 14 rem wie bisher;
            // noch längere Namen brechen um statt über den Rand zu laufen.
            .'[data-app-switcher] .fi-dropdown-panel{width:max-content;min-width:14rem}'
            .'[data-app-switcher] .fi-dropdown-list-item-label{white-space:normal;overflow-wrap:anywhere}'
            // Rückfall-Hinweis übersetzbarer Texte als Platzhalter: grau und kursiv (TranslatableInputs).
            .'.saft-translation-fallback::placeholder{font-style:italic;color:var(--gray-400)}.dark .saft-translation-fallback::placeholder{color:var(--gray-500)}'
            .'.saft-file-more{font-size:.75rem;color:var(--gray-500);cursor:pointer}.saft-file-more:hover{text-decoration:underline}'
            // Vorschau im Overlay (resources/views/filament/file-preview.blade.php), über den Dialogen von Filament.
            .'.saft-file-preview{position:fixed;inset:0;z-index:60;display:flex;align-items:center;justify-content:center;padding:1rem}'
            .'.saft-file-preview-backdrop{position:absolute;inset:0;background:rgb(3 7 18 / .75)}'
            .'.saft-file-preview-window{position:relative;display:flex;flex-direction:column;width:min(64rem,100%);height:min(48rem,100%);background:#fff;border-radius:.75rem;overflow:hidden;box-shadow:0 25px 50px -12px rgb(0 0 0 / .4)}'
            .'.dark .saft-file-preview-window{background:var(--gray-900)}'
            .'.saft-file-preview-header{display:flex;align-items:center;gap:.5rem;padding:.5rem .75rem;border-bottom:1px solid var(--gray-200)}'
            .'.dark .saft-file-preview-header{border-color:var(--gray-700)}'
            .'.saft-file-preview-name{flex:1;min-width:0;font-weight:600;font-size:.875rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
            .'.saft-file-preview-count{font-size:.75rem;color:var(--gray-500);font-variant-numeric:tabular-nums}'
            .'.saft-file-preview-action,.saft-file-preview-nav{display:inline-flex;align-items:center;justify-content:center;padding:.375rem;border-radius:.5rem;color:var(--gray-500)}'
            .'.saft-file-preview-action:hover,.saft-file-preview-nav:hover{background:var(--gray-100);color:var(--gray-700)}'
            .'.dark .saft-file-preview-action:hover,.dark .saft-file-preview-nav:hover{background:var(--gray-800);color:var(--gray-200)}'
            .'.saft-file-preview-icon{width:1.25rem;height:1.25rem}'
            .'.saft-file-preview-body{position:relative;flex:1;min-height:0;display:flex;align-items:center;justify-content:center;background:var(--gray-50)}'
            .'.dark .saft-file-preview-body{background:var(--gray-950)}'
            .'.saft-file-preview-image{max-width:100%;max-height:100%;object-fit:contain}'
            .'.saft-file-preview-pdf{width:100%;height:100%;border:0}'
            .'.saft-file-preview-nav{position:absolute;top:50%;transform:translateY(-50%);z-index:1;background:rgb(255 255 255 / .85)}'
            .'.dark .saft-file-preview-nav{background:rgb(17 24 39 / .85)}'
            .'.saft-file-preview-prev{left:.5rem}.saft-file-preview-next{right:.5rem}'
            .'.saft-file-preview-none{display:flex;flex-direction:column;align-items:center;gap:.75rem;color:var(--gray-500);font-size:.875rem}'
            .'.saft-file-preview-doc{width:3rem;height:3rem}'
            .'.saft-file-preview-download{color:var(--primary-600);font-weight:600}.saft-file-preview-download:hover{text-decoration:underline}'
            // Technische Details eines fehlgeschlagenen Laufs (geplante Aufgaben).
            .'.saft-error-detail{font-size:.875rem}.saft-error-detail-hint{color:var(--gray-500);margin-bottom:.75rem}'
            .'.saft-error-detail dt{font-weight:600;margin-top:.75rem}.saft-error-detail dd{margin-top:.25rem}'
            .'.saft-error-detail pre,.saft-error-detail code{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.8rem}'
            .'.saft-error-detail pre{white-space:pre-wrap;word-break:break-word;background:var(--gray-50);padding:.5rem .75rem;border-radius:.375rem;max-height:20rem;overflow:auto}'
            .'.dark .saft-error-detail pre{background:color-mix(in oklab,var(--gray-800) 70%,transparent)}'
            // Hervorhebung der ausgewählten Zeile in der Master-Detail-Kaskade (Filament-Farbvariablen, Dark Mode).
            .'.saft-row-selected > td{background-color:color-mix(in oklab,var(--saft-highlight) 14%,transparent)!important}'
            .'.saft-row-selected > td:first-child{box-shadow:inset 3px 0 0 var(--saft-highlight)}'
            .self::pinnedColumnStyles()
            // Verlauf eines Datensatzes: Zeitpunkt, Person und Änderung einer Zeile oben ausgerichtet (B-174).
            .'.saft-history td{vertical-align:top}'
            // Filterdialog der Datenansicht: 86 rem (B-158). Filaments Breite des Dropdowns ist !important in der Ebene
            // „components“; eine Regel ausserhalb der Ebene verlöre dagegen, deshalb in derselben Ebene und genauer.
            .'@layer components{.fi-dropdown .fi-dropdown-panel.saft-filters-wide{max-width:86rem!important}}'
            // Seiten mit fester Breite, aber linksbündig (statt mittig), z. B. App-Einstellungen.
            .'body.saft-content-left .fi-main{margin-inline:0}'
            .'.fi-sidebar.fi-sidebar-open{min-width:14rem;max-width:calc(100vw - 3rem)}'
            .'@media (min-width:1024px){.fi-sidebar.fi-sidebar-open{max-width:min(28rem,45vw)}}'
            // Datenansicht (Tabellen, Kurzanzeigen, Reiter), Admin-Listen und Tabellen in Bearbeitungsmasken
            // nur so breit wie ihr Inhalt, höchstens so breit wie der Platz; breitere scrollen wie bisher.
            // Nicht auf dem Handy und nicht in den Dashboard-Kacheln.
            .'@media (min-width:640px){'
            .':is(.saft-data-page .fi-page-content :is(.fi-ta,.fi-sc-section,.fi-sc-tabs),'
            .'.fi-resource-list-records-page .fi-page-content .fi-ta,.fi-resource-relation-manager .fi-ta,.saft-fit-table)'
            .'{width:fit-content;max-width:100%}'
            // Tabelle mit ihrer Kurzanzeige: der Behälter so breit wie die Tabelle, die Kurzanzeige füllt ihn.
            // Mindestbreite wie bei den Tabellen (unten): Im Behälter ließe sie sich nicht auflösen (100 % von
            // „so breit wie der Inhalt“), die Blätterleiste würde zu schmal. Die Tabelle füllt den Behälter.
            .'.saft-data-page .saft-table-with-record{width:fit-content;max-width:100%;min-width:min(100%,46rem)}'
            // Admin-Listen mit App-Auswahl (HasAppTabs): Inhalt so breit wie die Tabelle, die Auswahl darüber gleich breit.
            .'.fi-resource-list-records-page .fi-page-content:has(.saft-app-select){width:fit-content;max-width:100%}'
            .'.saft-data-page .saft-table-with-record .fi-ta{width:100%}'
            // Platzhalter eines Reiters, der erst beim Öffnen nachlädt (B-151): ungefähr Tabellenhöhe, kein Springen.
            .'.saft-detail-placeholder{display:flex;align-items:center;justify-content:center;min-height:12rem;color:var(--gray-400)}'
            .'.saft-detail-placeholder-icon{width:1.5rem;height:1.5rem}'
            // Filament kürzt die Blätterleiste schmaler Tabellen; „1 bis 10 von 30“ und „pro Seite“ bleiben sichtbar.
            .':is(.saft-data-page,.fi-resource-list-records-page,.fi-resource-relation-manager) .fi-pagination'
            .' .fi-pagination-overview{display:inline}'
            .':is(.saft-data-page,.fi-resource-list-records-page,.fi-resource-relation-manager) .fi-pagination'
            .' .fi-pagination-records-per-page-select:not(.fi-compact){display:inline}'
            .':is(.saft-data-page,.fi-resource-list-records-page,.fi-resource-relation-manager) .fi-pagination'
            .' .fi-pagination-records-per-page-select.fi-compact{display:none}'
            // Seitenzahlen mit Pfeilen statt „Vorherige/Nächste“, sobald die Blätterleiste Platz dafür hat
            // (Filament schaltet erst ab 56rem um; die Leiste ist selbst der Container der Abfrage).
            .'@container (min-width:40rem){'
            .':is(.saft-data-page,.fi-resource-list-records-page,.fi-resource-relation-manager) .fi-pagination:not(.fi-simple)'
            .' :is(.fi-pagination-previous-btn,.fi-pagination-next-btn){display:none}'
            .':is(.saft-data-page,.fi-resource-list-records-page,.fi-resource-relation-manager) .fi-pagination'
            .' .fi-pagination-items{display:flex}}'
            // Mindestbreite, damit Übersicht, „pro Seite“ und Seitenzahlen auch unter schmalen Tabellen Platz haben.
            .':is(.saft-data-page .fi-page-content .fi-ta,.fi-resource-list-records-page .fi-page-content .fi-ta,'
            .'.fi-resource-relation-manager .fi-ta){min-width:min(100%,46rem)}}'
            .self::highContrastStyles('html.saft-hc')
            .'@media (prefers-contrast:more){'.self::highContrastStyles('html.saft-hc-auto').'}'
            .'</style>';
    }

    /**
     * Fixierte Spalten (B-257, PinsTableColumns). Anzahl und Abstände setzt das Skript am Scrollbereich. Die Zellen decken
     * mit der Grundfarbe der Tabelle; darüber liegen als Farbverläufe die Tönung der Zeile (Hover, markiert) und die der
     * ausgewählten Zeile, beide wie bei den übrigen Zellen halbdurchsichtig.
     */
    private static function pinnedColumnStyles(): string
    {
        $css = '.saft-pin-choice{display:grid;gap:1rem;width:100%}'
            .'.saft-pin-label{display:grid;gap:.375rem;font-size:.875rem;font-weight:500}'
            .'.fi-ta-content-ctn[data-saft-pins]{isolation:isolate;scroll-padding-inline-start:var(--saft-pin-width)}'
            .'.fi-ta-content-ctn[data-saft-pins] .fi-ta-table>thead,.fi-ta-content-ctn[data-saft-pins] .fi-ta-row.fi-selected{--saft-pin-row:var(--gray-50)}'
            .'.dark .fi-ta-content-ctn[data-saft-pins] .fi-ta-table>thead,.dark .fi-ta-content-ctn[data-saft-pins] .fi-ta-row.fi-selected{--saft-pin-row:rgb(255 255 255 / .05)}'
            // Wie Filament nur, wo es ein Zeigegerät gibt; sonst wäre die Zeile nur im fixierten Teil getönt.
            .'@media (hover:hover){.fi-ta-content-ctn[data-saft-pins] .fi-ta-row.fi-clickable:hover{--saft-pin-row:var(--gray-50)}'
            .'.dark .fi-ta-content-ctn[data-saft-pins] .fi-ta-row.fi-clickable:hover{--saft-pin-row:rgb(255 255 255 / .05)}}'
            .'.fi-ta-content-ctn[data-saft-pins] .saft-row-selected{--saft-pin-selected:color-mix(in oklab,var(--saft-highlight) 14%,transparent)}';

        foreach ([1, 2, 3, 4] as $count) {
            $area = ".fi-ta-content-ctn[data-saft-pins=\"{$count}\"]";
            $cells = "{$area} .fi-ta-table>*>tr>:nth-child(-n+{$count})";
            $last = "{$area}.saft-scrolled .fi-ta-table>*>tr>:nth-child({$count})::after";
            $css .= "{$cells}{position:sticky;z-index:1;background-color:#fff!important;"
                .'background-image:linear-gradient(var(--saft-pin-selected,transparent),var(--saft-pin-selected,transparent)),'
                .'linear-gradient(var(--saft-pin-row,transparent),var(--saft-pin-row,transparent))}'
                .".dark {$cells}{background-color:var(--gray-900)!important}"
                ."{$last}{content:'';position:absolute;inset-block:0;inset-inline-end:0;width:1px;background:var(--gray-300);"
                .'box-shadow:2px 0 4px rgb(0 0 0 / .18);pointer-events:none}'
                .".dark {$last}{background:var(--gray-600);box-shadow:2px 0 5px rgb(0 0 0 / .6)}"
                ."{$area} .fi-ta-table>*>tr>:nth-child({$count}){inset-inline-start:".($count === 1 ? '0' : "var(--saft-pin-{$count})").'}';

            for ($number = 1; $number < $count; $number++) {
                $css .= "{$area} .fi-ta-table>*>tr>:nth-child({$number}){inset-inline-start:".($number === 1 ? '0' : "var(--saft-pin-{$number})").'}';
            }
        }

        return $css;
    }

    private static function highContrastStyles(string $scope): string
    {
        $light = [];
        $dark = [];

        foreach (FilamentColor::getColors() as $name => $palette) {
            foreach (self::LIGHT_SHIFT as $shade => $target) {
                if (isset($palette[$shade], $palette[$target])) {
                    $light[] = "--{$name}-{$shade}:{$palette[$target]}";
                }
            }

            foreach (self::DARK_SHIFT as $shade => $target) {
                if (isset($palette[$shade], $palette[$target])) {
                    $dark[] = "--{$name}-{$shade}:{$palette[$target]}";
                }
            }
        }

        return "{$scope}:not(.dark){".implode(';', $light).'}'
            ."{$scope}.dark{".implode(';', $dark).'}'
            // Platzhalter wie Hilfstexte, nicht blasser.
            ."{$scope} ::placeholder{color:var(--gray-500)!important;opacity:1}"
            // Deutlicher Tastaturfokus.
            ."{$scope} :focus-visible{outline:3px solid var(--primary-600)!important;outline-offset:2px}"
            ."{$scope}.dark :focus-visible{outline-color:var(--primary-400)!important}"
            // Kräftige Rahmen um Eingaben, Abschnitte, Tabellen und Fenster.
            ."{$scope} :is(.fi-input-wrp,.fi-section,.fi-ta-ctn,.fi-modal-window,.fi-dropdown-panel){box-shadow:0 0 0 1px var(--gray-500)!important}"
            // Links unterstrichen.
            ."{$scope} :is(a.fi-link,.fi-ta-text a,.fi-in-text a,.fi-fo-field-wrp-hint a){text-decoration:underline}"
            // Aktiver Menüeintrag und ausgewählte Zeile nicht nur über die Farbe.
            ."{$scope} .fi-sidebar-item.fi-active > .fi-sidebar-item-btn{box-shadow:inset 3px 0 0 var(--primary-600)}"
            ."{$scope}.dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn{box-shadow:inset 3px 0 0 var(--primary-400)}"
            ."{$scope} .saft-row-selected > td{border-block:2px solid var(--saft-highlight)}"
            // Farbige Schaltflächen: weiße Schrift auf dunklem Grund (mind. 7:1), auch im dunklen Modus,
            // in dem die übrigen Abstufungen für Text heller werden.
            ."{$scope} .fi-btn.fi-color:not(.fi-outlined){background-color:var(--color-600)!important;color:#fff!important}"
            ."{$scope} .fi-btn.fi-color:not(.fi-outlined):hover{background-color:var(--color-700)!important}"
            ."{$scope}.dark .fi-btn.fi-color:not(.fi-outlined){background-color:var(--color-800)!important}"
            ."{$scope}.dark .fi-btn.fi-color:not(.fi-outlined):hover{background-color:var(--color-900)!important}"
            ."{$scope} .fi-btn.fi-color:not(.fi-outlined) :is(.fi-icon,svg){color:#fff!important}";
    }
}
