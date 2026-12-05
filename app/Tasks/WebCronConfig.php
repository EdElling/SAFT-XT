<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Settings\AppSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Wirksame Einrichtung des Web-Cron (B-117, B-218): Ein in der Oberfläche erzeugtes Token geht vor WEB_CRON_TOKEN,
 * solange der Web-Cron dort eingeschaltet ist; sonst gilt die .env als Vorgabe. Zeitbudget und Mindestabstand kommen
 * aus den Einstellungen, leer aus der .env. Hält ausserdem Zeitpunkt und Ergebnis des letzten Aufrufs fest.
 */
final class WebCronConfig
{
    public const string SOURCE_SETTINGS = 'settings';

    public const string SOURCE_ENV = 'env';

    public const int MIN_TOKEN_LENGTH = 32;

    private const string LAST_CALL = 'tasks:web-cron';

    private const string LAST_RESULT = 'tasks:web-cron:result';

    public function __construct(private readonly AppSettings $settings) {}

    /** Das gültige Token; null, wenn der Web-Cron nicht eingerichtet ist (dann gibt es die Adresse nicht). */
    public function token(): ?string
    {
        return match ($this->source()) {
            self::SOURCE_SETTINGS => (string) $this->settings->web_cron_token,
            self::SOURCE_ENV => $this->envToken(),
            default => null,
        };
    }

    /** Herkunft des gültigen Tokens: Oberfläche, .env oder null (nicht eingerichtet). */
    public function source(): ?string
    {
        if ($this->settings->web_cron_enabled && self::usable((string) $this->settings->web_cron_token)) {
            return self::SOURCE_SETTINGS;
        }

        return $this->hasEnvToken() ? self::SOURCE_ENV : null;
    }

    public function hasEnvToken(): bool
    {
        return self::usable($this->envToken());
    }

    /** Zeitbudget je Aufruf in Sekunden. */
    public function budget(): int
    {
        return max(1, $this->settings->web_cron_budget ?? (int) config('tasks.web_cron.budget', 25));
    }

    /** Mindestabstand zweier Aufrufe in Sekunden. */
    public function minInterval(): int
    {
        return max(0, $this->settings->web_cron_min_interval ?? (int) config('tasks.web_cron.min_interval', 55));
    }

    public function rememberCall(): void
    {
        Cache::forever(self::LAST_CALL, now()->toIso8601String());
        Cache::forget(self::LAST_RESULT);
    }

    /** Letzter angenommener Aufruf; null, wenn der Web-Cron noch nie lief. */
    public static function lastCall(): ?CarbonImmutable
    {
        $value = Cache::get(self::LAST_CALL);

        return is_string($value) ? CarbonImmutable::parse($value) : null;
    }

    /** @param  array{tasks: int, failed: int, work: int, seconds: float}  $result */
    public function rememberResult(array $result): void
    {
        Cache::forever(self::LAST_RESULT, $result);
    }

    /**
     * Ergebnis des letzten Aufrufs; null, solange er läuft, abgebrochen wurde oder es noch keinen gab.
     *
     * @return array{tasks: int, failed: int, work: int, seconds: float}|null
     */
    public static function lastResult(): ?array
    {
        $value = Cache::get(self::LAST_RESULT);

        return is_array($value) && isset($value['tasks'], $value['failed'], $value['work'], $value['seconds']) ? $value : null;
    }

    private function envToken(): string
    {
        return (string) config('tasks.web_cron.token', '');
    }

    private static function usable(string $token): bool
    {
        return strlen($token) >= self::MIN_TOKEN_LENGTH;
    }
}
