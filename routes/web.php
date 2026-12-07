<?php

declare(strict_types=1);

use App\Http\Controllers\AppSwitchController;
use App\Http\Controllers\Auth\IdleSessionController;
use App\Http\Controllers\Auth\SsoController;
use App\Http\Controllers\BrandingController;
use App\Http\Controllers\DocumentationImageController;
use App\Http\Controllers\ProcessFileController;
use App\Http\Controllers\RecordFileController;
use App\Http\Controllers\RoleSimulationController;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\WebCronController;
use App\Http\Controllers\WorkDownloadController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Keine öffentliche Startseite: direkt in die Anwendung.
Route::redirect('/', '/admin');

// Logo (B-126): auch auf der Anmeldeseite, also ohne Anmeldung.
Route::middleware(['throttle:120,1'])->get('branding/logo', [BrandingController::class, 'logo'])->name('branding.logo');

// „Ansicht als Rolle“ beenden: außerhalb des Panels, damit es auch mit sehr wenigen Rechten geht.
Route::middleware(['auth'])->post('role-simulation/stop', [RoleSimulationController::class, 'stop'])->name('role-simulation.stop');

// Bilder der Online-Hilfe „Dokumentation“ (aus docs/manual/images, nur angemeldet).
Route::middleware(['auth'])->get('documentation/images/{lang}/{file}', DocumentationImageController::class)
    ->where(['lang' => 'de|en|fr|it', 'file' => '[A-Za-z0-9_-]+\.(png|svg)'])
    ->name('documentation.image');

// Hell/Dunkel/System je Benutzer speichern (Umschalter im Benutzermenü, siehe PanelAppearance::themeScript).
// Dateien in Feldern vom Typ „Datei“: nur mit Leserecht auf Tabelle und Datensatz (B-021).
Route::middleware(['auth'])->get('files/{file}', RecordFileController::class)->whereUuid('file')->name('files.show');

// Ergebnisdatei einer Arbeit (Fundament 2, F3a).
Route::middleware(['auth'])->get('work/{uuid}/download', WorkDownloadController::class)->whereUuid('uuid')->name('work.download');

// Sammeldatei eines Laufs mit document.generate (B-142 P1b.2).
Route::middleware(['auth'])->get('processes/{uuid}/files/{index}', ProcessFileController::class)->whereUuid('uuid')->whereNumber('index')->name('processes.file');

// Aktuelle App wechseln (B-107).
Route::middleware(['auth', 'throttle:60,1'])->post('apps/{app}/switch', AppSwitchController::class)->whereNumber('app')->name('apps.switch');
Route::middleware(['auth', 'throttle:30,1'])->post('my-theme', [ThemeController::class, 'store'])->name('my-theme');

// Abmelden nach Inaktivität (B-162): Restzeit (zählt nicht als Bedienung) und Bedienung ohne eigene Anfrage melden.
Route::middleware(['auth', 'throttle:30,1'])->get('session/idle', [IdleSessionController::class, 'status'])->name('session.idle');
Route::middleware(['auth', 'throttle:30,1'])->post('session/activity', [IdleSessionController::class, 'activity'])->name('session.activity');

// Single Sign-On. {identityProvider} wird über den Slug aufgelöst.
Route::middleware(['guest', 'throttle:30,1'])->prefix('auth')->name('auth.')->group(function (): void {
    Route::get('sso/{identityProvider}/redirect', [SsoController::class, 'redirect'])->name('sso.redirect');
    Route::get('sso/{identityProvider}/callback', [SsoController::class, 'callback'])->name('sso.callback');
    // SAML-ACS Stufe 2 (mit Session), siehe SsoController::samlAcs().
    Route::get('saml/{identityProvider}/acs/{key}', [SsoController::class, 'samlAcsComplete'])
        ->where('key', '[A-Za-z0-9]{40}')
        ->name('saml.acs.complete');
});

// SAML-ACS Stufe 1: Cross-Site-POST vom IdP. Bewusst OHNE Session/Cookies – sonst würde
// eine neue Session das (wegen SameSite=Lax nicht mitgesendete) Session-Cookie überschreiben.
// Kein CSRF-Token möglich; die Prüfung erfolgt über Signatur und InResponseTo in Stufe 2.
Route::post('auth/saml/{identityProvider}/acs', [SsoController::class, 'samlAcs'])
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ])
    ->middleware('throttle:30,1')
    ->name('auth.saml.acs');

// Web-Cron (B-117): geplante Aufgaben und Arbeiten ohne Cron-Dienst, von aussen mit Token aufgerufen. Ohne Session
// und Cookies; die Drossel je IP bremst das Raten des Tokens.
Route::match(['get', 'post'], 'web-cron', WebCronController::class)
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ])
    ->middleware('throttle:10,1')
    ->name('web-cron');

Route::get('auth/saml/{identityProvider}/metadata', [SsoController::class, 'metadata'])->name('auth.saml.metadata');

// SAML Single Logout Service: nur HTTP-Redirect (GET), damit das Session-Cookie
// (SameSite=Lax) mitgesendet wird. Nicht "guest": IdP-initiiert ist der Nutzer angemeldet.
Route::get('auth/saml/{identityProvider}/sls', [SsoController::class, 'samlSls'])
    ->middleware('throttle:30,1')
    ->name('auth.saml.sls');
