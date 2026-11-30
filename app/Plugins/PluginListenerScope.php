<?php

declare(strict_types=1);

namespace App\Plugins;

use Closure;
use Illuminate\Support\Facades\Log;

/**
 * Welches Plugin gerade einen RecordListener ausführt (B-020 Z2c-i, ARCHITECTURE Nr. 37). PluginRegistry::listen()
 * führt jeden Handler in within() aus; ein Listener, der selbst Änderungen schreibt, löst weitere Listener aus, darum
 * ein Stapel. Liest der Handler mit dem Zeilenrechte-Scope eine Tabelle, die für die Person eingeschränkt ist, schreibt
 * RowAccessScope über noticeFiltered() einen Hinweis ins Systemprotokoll – einmal je Plugin und Tabelle je Instanz
 * (scoped, also je Request bzw. je Arbeit): Das gefilterte Ergebnis ist die sichere Voreinstellung, aber Fachlogik, die
 * alle Datensätze braucht, bekommt so ein stillschweigend falsches Ergebnis statt einer Meldung; sie liest mit
 * withoutAuthorization().
 */
final class PluginListenerScope
{
    /** @var list<string> Plugin-IDs, innerstes zuletzt */
    private array $stack = [];

    /** @var array<string, true> „plugin|tabelle“, schon gemeldet */
    private array $noticed = [];

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function within(string $pluginId, Closure $callback): mixed
    {
        $this->stack[] = $pluginId;

        try {
            return $callback();
        } finally {
            array_pop($this->stack);
        }
    }

    /** Das Plugin des innersten laufenden Listeners, sonst null. */
    public function current(): ?string
    {
        return $this->stack === [] ? null : $this->stack[array_key_last($this->stack)];
    }

    /** Hinweis, dass ein Listener eine für die Person eingeschränkte Tabelle gefiltert liest (einmal je Plugin und Tabelle). */
    public function noticeFiltered(string $table): void
    {
        $plugin = $this->current();

        if ($plugin === null || isset($this->noticed[$plugin.'|'.$table])) {
            return;
        }

        $this->noticed[$plugin.'|'.$table] = true;
        Log::notice('row_access.listener_filtered', ['plugin' => $plugin, 'table' => $table]);
    }
}
