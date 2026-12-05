<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Apps\AppRemover;
use App\Models\ScheduledTask;
use App\Tasks\TaskRunner;
use App\Work\TimeLimit;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

/**
 * Web-Cron (B-117): Hosting ohne Cron-Dienst ruft diese Adresse von aussen auf, z. B. jede Minute. Sie tut dasselbe
 * wie der Cron-Eintrag – fällige Aufgaben, dann offene Arbeiten –, aber im Zeitlimit des Webservers: Nach dem Budget
 * (tasks.web_cron.budget) beginnt keine weitere Aufgabe, der Rest läuft beim nächsten Aufruf. Geschützt durch ein
 * Token aus der .env; ohne Token gibt es die Adresse nicht. Die Antwort nennt nur Zahlen.
 */
class WebCronController extends Controller
{
    private const string LAST_CALL = 'tasks:web-cron';

    private const string LOCK = 'tasks:web-cron:lock';

    /** Ein abgebrochener Aufruf gibt die Sperre nicht frei; so lange hält sie höchstens (Sekunden). */
    private const int LOCK_SECONDS = 600;

    private const int MIN_TOKEN_LENGTH = 32;

    public function __invoke(Request $request, TaskRunner $runner, AppRemover $remover, TimeLimit $timeLimit): JsonResponse
    {
        $token = (string) config('tasks.web_cron.token', '');
        abort_if(strlen($token) < self::MIN_TOKEN_LENGTH, 404);

        $given = $request->bearerToken() ?? $request->query('token');
        abort_unless(is_string($given) && hash_equals($token, $given), 403);

        $lock = Cache::lock(self::LOCK, self::LOCK_SECONDS);

        if (! $lock->get()) {
            return $this->tooEarly(max(1, (int) config('tasks.web_cron.min_interval', 55)));
        }

        try {
            $wait = $this->secondsUntilAllowed();

            if ($wait > 0) {
                return $this->tooEarly($wait);
            }

            Cache::forever(self::LAST_CALL, now()->toIso8601String());

            // Web-Cron-Dienste brechen die Anfrage oft nach 30 Sekunden ab; die begonnene Aufgabe läuft trotzdem zu Ende.
            ignore_user_abort(true);

            $budget = $timeLimit->budget((float) config('tasks.web_cron.budget', 25));
            $deadline = microtime(true) + $budget;

            $runs = collect($runner->runDue($deadline));
            $remover->runDue();

            $work = 0;
            $remaining = $deadline - microtime(true);

            if ($remaining >= 1.0) {
                Artisan::call('work:run', ['--budget' => $remaining]);
                $work = count(array_filter(explode("\n", trim(Artisan::output()))));
            }

            return response()->json([
                'tasks' => $runs->count(),
                'failed' => $runs->where('status', ScheduledTask::FAILED)->count(),
                'work' => $work,
            ]);
        } finally {
            $lock->release();
        }
    }

    /** Letzter angenommener Aufruf des Web-Cron; null, wenn er noch nie lief. */
    public static function lastCall(): ?CarbonImmutable
    {
        $value = Cache::get(self::LAST_CALL);

        return is_string($value) ? CarbonImmutable::parse($value) : null;
    }

    private function secondsUntilAllowed(): int
    {
        $last = self::lastCall();
        $interval = max(0, (int) config('tasks.web_cron.min_interval', 55));

        return $last === null ? 0 : max(0, $interval - (int) $last->diffInSeconds(now()));
    }

    private function tooEarly(int $seconds): JsonResponse
    {
        return response()->json(['message' => 'Too Many Requests'], 429, ['Retry-After' => (string) $seconds]);
    }
}
