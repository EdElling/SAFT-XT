<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\Auth\RoleSimulation;
use App\DynamicData\Write\WriteContext;
use App\Filament\Pages\DynamicDataPage;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Support\AppLocale;
use App\Support\Bell;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Meldungen persönlicher Benachrichtigungen (B-142 P2.4, ARCHITECTURE Nr. 51, 82): RuleEngine stellt einen Treffer in
 * der Transaktion an (queue()), gemeldet wird erst nach dem Commit des äussersten Schreibvorgangs; ein Zurückrollen und
 * ein Probelauf verwerfen ihn.
 *
 * Vor dem Melden prüft SAFT als die Eigentümerin: Ruht die Regel nicht (PersonalRules::dormant()) und sieht sie den
 * Datensatz nach ihren Zeilenrechten (Lesestelle mit scope „person“)? Dann eine Meldung in der Glocke mit Pfad-Link auf
 * den Datensatz (Nr. 64). Je Regel und Anfrage bzw. Arbeit höchstens MAX_SINGLE einzelne Meldungen, danach einmal eine
 * Sammelmeldung mit Link auf die Tabelle (Nutzerentscheid 11.12.2026). Als „scoped“ gebunden.
 */
final class PersonalRuleNotifier
{
    public const int MAX_SINGLE = 5;

    /** @var array<int, int> Regel => gemeldete Datensätze in dieser Anfrage bzw. Arbeit */
    private array $sent = [];

    public function __construct(private readonly RoleSimulation $simulation) {}

    /**
     * @param  array<string, string>|string  $title  Titel je Sprache, Platzhalter schon eingesetzt
     * @param  array<string, string>|string|null  $text
     */
    public function queue(ProcessDefinition $definition, CustomTable $table, string $key, array|string $title, array|string|null $text): void
    {
        WriteContext::afterCommit(fn () => $this->deliver($definition, $table, $key, $title, $text));
    }

    /**
     * @param  array<string, string>|string  $title
     * @param  array<string, string>|string|null  $text
     */
    private function deliver(ProcessDefinition $definition, CustomTable $table, string $key, array|string $title, array|string|null $text): void
    {
        $id = (int) $definition->id;
        $count = $this->sent[$id] ?? 0;

        if ($count > self::MAX_SINGLE) {
            return;
        }

        $owner = $definition->owner_id === null ? null : User::query()->find($definition->owner_id);

        if (! $owner instanceof User || PersonalRules::dormant($definition, $owner, $table) !== null) {
            return;
        }

        $owner->current_app_id = $definition->app_id;

        if (! $this->asOwner($owner, static fn (): bool => DynamicRecord::forTable($table)->newQuery()->whereKey($key)->exists())) {
            return;
        }

        $this->sent[$id] = ++$count;
        $previous = App::getLocale();

        try {
            $locale = AppLocale::forUser($owner);
            App::setLocale($locale);

            if ($count > self::MAX_SINGLE) {
                $notification = Notification::make()
                    ->title(__('rules.personal.more_title', ['name' => $definition->displayName()]))
                    ->body(__('rules.personal.more_body', ['max' => self::MAX_SINGLE, 'table' => (string) $table->label]))
                    ->actions([Action::make('open')->label(__('rules.personal.open_table'))->url(DynamicDataPage::urlFor($table->name))]);
            } else {
                $notification = Notification::make()
                    ->title(self::text($title, $locale))
                    ->actions([Action::make('open')->label(__('rules.personal.open_record'))->url(DynamicDataPage::urlFor($table->name, $key))]);
                $body = $text === null ? '' : self::text($text, $locale);
                $notification->body(trim($body.($body === '' ? '' : "\n").__('rules.personal.because', ['name' => $definition->displayName()])));
            }

            Bell::send($owner, $notification->info());
        } finally {
            App::setLocale($previous);
        }
    }

    /**
     * Prüfung als die Eigentümerin, ohne „Ansicht als Rolle“ der Person, die gerade speichert (wie WorkRunner).
     *
     * @param  Closure(): bool  $check
     */
    private function asOwner(User $owner, Closure $check): bool
    {
        $guard = Auth::guard();
        $previous = $guard->user();
        $simulated = $this->simulation->active();
        $person = $this->simulation->person();
        $this->simulation->restore(null);
        $guard->setUser($owner);

        try {
            // Lesestelle scope person (read-sites.json): Meldet nur, was die Eigentümerin sehen darf (Nr. 51).
            return $check();
        } finally {
            $this->simulation->restore($simulated, $person);

            if ($previous !== null) {
                $guard->setUser($previous);
            } elseif (method_exists($guard, 'forgetUser')) {
                $guard->forgetUser();
            }
        }
    }

    /** @param  array<string, string>|string  $text */
    private static function text(array|string $text, string $locale): string
    {
        if (is_string($text)) {
            return $text;
        }

        foreach (AppLocale::chain($locale) as $candidate) {
            if (($text[$candidate] ?? '') !== '') {
                return $text[$candidate];
            }
        }

        return (string) (reset($text) ?: '');
    }
}
