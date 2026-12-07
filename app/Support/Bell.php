<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Filament\Notifications\DatabaseNotification;
use Filament\Notifications\Notification;

/**
 * Der einzige Weg in die Glocke (ARCHITECTURE Nr. 64): speichert eine Meldung sofort, ohne Queue-Worker (Filaments
 * sendToDatabase() stellt sie in die Warteschlange; SAFT läuft ohne Worker), und kürzt Links auf die eigene Adresse auf
 * den Pfad. Hintergrundarbeit bildet ihre Adressen aus APP_URL; als Pfad gilt der Link für die Adresse, unter der SAFT
 * gerade geöffnet ist, auch wenn APP_URL falsch ist oder sich später ändert (B-221). Die Sprache setzen die Aufrufer.
 */
final class Bell
{
    public static function send(User $user, Notification $notification): void
    {
        $data = $notification->getDatabaseMessage();
        $data['actions'] = self::localActions($data['actions'] ?? []);

        $user->notifyNow(new DatabaseNotification($data));
    }

    /**
     * Link auf die eigene Adresse (Host aus APP_URL bzw. der laufenden Anfrage) ohne Schema und Host, mit vollem Pfad
     * (auch einem Unterverzeichnis), Abfrage und Anker; fremde und relative Adressen bleiben.
     */
    public static function localUrl(?string $url): ?string
    {
        $parts = $url === null ? false : parse_url($url);

        if (! is_array($parts) || ! isset($parts['host']) || ! in_array(self::origin($parts), self::ownOrigins(), true)) {
            return $url;
        }

        return ($parts['path'] ?? '/')
            .(isset($parts['query']) ? '?'.$parts['query'] : '')
            .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }

    /**
     * @param  array<int, mixed>  $actions  Aktionen bzw. Gruppen als Array (Action::toArray(), ActionGroup::toArray())
     * @return array<int, mixed>
     */
    private static function localActions(array $actions): array
    {
        foreach ($actions as $index => $action) {
            if (! is_array($action)) {
                continue;
            }

            if (is_string($action['url'] ?? null)) {
                $action['url'] = self::localUrl($action['url']);
            }

            if (is_array($action['actions'] ?? null)) {
                $action['actions'] = self::localActions($action['actions']);
            }

            $actions[$index] = $action;
        }

        return $actions;
    }

    /** @return list<string> */
    private static function ownOrigins(): array
    {
        return array_values(array_unique(array_filter(array_map(static function (string $root): ?string {
            $parts = parse_url($root);

            return is_array($parts) && isset($parts['host']) ? self::origin($parts) : null;
        }, [(string) config('app.url'), url('/')]))));
    }

    /** @param  array{scheme?: string, host?: string, port?: int}  $parts */
    private static function origin(array $parts): string
    {
        $port = $parts['port'] ?? (strtolower($parts['scheme'] ?? '') === 'http' ? 80 : 443);

        return strtolower($parts['host'] ?? '').':'.$port;
    }
}
