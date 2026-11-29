<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Einfache Texte der Wertelisten einmalig auf ein Objekt je Sprache umstellen (B-194 E1, I18N.md 5.4): Ein Text
 * ohne Sprache galt bisher als Text der Vorgabesprache. Wird die Vorgabe mit E1 eine änderbare Einstellung, bekäme er
 * bei einem Wechsel eine andere Bedeutung. Darum wird er zu {<vorgabe>: text} mit der Vorgabe aus den soeben
 * angelegten Einstellungen (Settings-Migration 107); danach schreiben die Normalizer nur noch Objekte.
 * Meldungen der Tabellenregeln und Bezeichnungen angebundener Tabellen sind schon Objekte.
 */
return new class extends Migration
{
    public function up(): void
    {
        $default = $this->defaultLocale();

        DB::table('custom_fields')->select(['id', 'options'])->orderBy('id')->chunkById(200, static function ($fields) use ($default): void {
            foreach ($fields as $field) {
                $options = is_string($field->options) ? json_decode($field->options, true) : $field->options;

                if (! is_array($options) || ! is_array($options['options'] ?? null)) {
                    continue;
                }

                $changed = false;

                foreach ($options['options'] as $i => $option) {
                    if (is_array($option) && is_string($option['label'] ?? null)) {
                        $options['options'][$i]['label'] = $option['label'] === '' ? [] : [$default => $option['label']];
                        $changed = true;
                    }
                }

                if ($changed) {
                    DB::table('custom_fields')->where('id', $field->id)->update(['options' => json_encode($options, JSON_UNESCAPED_UNICODE)]);
                }
            }
        });
    }

    public function down(): void
    {
        // Objekte je Sprache sind auch für ältere Stände lesbar; nichts zurückzunehmen.
    }

    /** Vorgabesprache aus den App-Einstellungen (Settings-Migration 107), sonst der Startwert aus der Konfiguration. */
    private function defaultLocale(): string
    {
        $stored = DB::table('settings')->where('group', 'app')->where('name', 'locale_default')->value('payload');
        $decoded = is_string($stored) ? json_decode($stored, true) : null;

        return is_string($decoded) && $decoded !== '' ? $decoded : (string) config('locales.default', 'de');
    }
};
