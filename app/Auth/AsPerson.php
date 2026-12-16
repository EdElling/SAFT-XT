<?php

declare(strict_types=1);

namespace App\Auth;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Auth;

/**
 * Eine Prüfung als eine **gegebene** Person, ohne „Ansicht als Rolle“ der angemeldeten Person (wie WorkRunner): Lesestellen
 * mit scope „person“ folgen dann ihren Rechten und Zeilenrechten. Danach gilt wieder die angemeldete Person.
 * Für persönliche Regeln (Nr. 51) und die Parameterart „Person“ (B-272 W1).
 */
final readonly class AsPerson
{
    public function __construct(private RoleSimulation $simulation) {}

    /**
     * @template T
     *
     * @param  Closure(): T  $check
     * @return T
     */
    public function run(User $person, Closure $check): mixed
    {
        $guard = Auth::guard();
        $previous = $guard->user();
        $simulated = $this->simulation->active();
        $simulatedPerson = $this->simulation->person();
        $this->simulation->restore(null);
        $guard->setUser($person);

        try {
            return $check();
        } finally {
            $this->simulation->restore($simulated, $simulatedPerson);

            if ($previous !== null) {
                $guard->setUser($previous);
            } elseif (method_exists($guard, 'forgetUser')) {
                $guard->forgetUser();
            }
        }
    }
}
