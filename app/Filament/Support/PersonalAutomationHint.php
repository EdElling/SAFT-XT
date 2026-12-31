<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\User;
use App\Processes\PersonalAutomations;
use Filament\Schemas\Components\Callout;
use Illuminate\Database\Eloquent\Model;

/**
 * Hinweis in den Dialogen der Benutzerverwaltung, was mit persönlichen Regeln und Läufen geschieht (B-308, ARCHITECTURE
 * Nr. 116): nur die Anzahl, keine Namen oder Inhalte.
 */
final class PersonalAutomationHint
{
    /**
     * @param  iterable<array-key, Model>  $people
     * @return list<Callout>
     */
    public static function trashing(iterable $people): array
    {
        return self::callout('trashing', self::count($people));
    }

    /**
     * @param  iterable<array-key, Model>  $people
     * @return list<Callout>
     */
    public static function restoring(iterable $people): array
    {
        return self::callout('restoring', self::count($people));
    }

    /**
     * @param  iterable<array-key, Model>  $people
     * @return list<Callout>
     */
    public static function erasing(iterable $people): array
    {
        $count = self::count($people);

        return self::callout('erasing', $count, array_values(array_filter([
            $count['open'] === 0 ? null : trans_choice('users.personal.open', $count['open'], ['count' => $count['open']]),
            $count['requests'] === 0 ? null : trans_choice('users.personal.requests', $count['requests'], ['count' => $count['requests']]),
        ])));
    }

    /**
     * @param  iterable<array-key, Model>  $people
     * @return array{rules: int, runs: int, open: int, requests: int}
     */
    private static function count(iterable $people): array
    {
        $ids = [];

        foreach ($people as $person) {
            if ($person instanceof User) {
                $ids[] = (int) $person->getKey();
            }
        }

        return app(PersonalAutomations::class)->count($ids);
    }

    /**
     * @param  array{rules: int, runs: int, open: int, requests: int}  $count
     * @param  list<string>  $more
     * @return list<Callout>
     */
    private static function callout(string $case, array $count, array $more = []): array
    {
        if ($count['rules'] + $count['runs'] === 0) {
            return [];
        }

        $list = implode(', ', array_filter([
            $count['rules'] === 0 ? null : trans_choice('users.personal.rules', $count['rules'], ['count' => $count['rules']]),
            $count['runs'] === 0 ? null : trans_choice('users.personal.runs', $count['runs'], ['count' => $count['runs']]),
        ]));

        $callout = Callout::make(__('users.personal.heading'))
            ->description(implode(' ', [__('users.personal.'.$case, ['list' => $list]), ...$more]));

        return [$case === 'restoring' ? $callout->info() : $callout->warning()];
    }
}
