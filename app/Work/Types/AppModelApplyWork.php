<?php

declare(strict_types=1);

namespace App\Work\Types;

use App\Ai\FormAssistant\AppModelAssistant;
use App\Ai\FormAssistant\AppPartAssistant;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantSession;
use App\Models\User;
use App\Work\LongSteps;
use App\Work\StepOutcome;
use App\Work\WorkPlan;
use App\Work\WorkStep;
use App\Work\WorkType;
use Illuminate\Support\Facades\Auth;

/**
 * Arbeit „Datenmodell anwenden“ (B-051 P6b.1a): den eingefrorenen Vorschlag des Assistenten · Gestalten anwenden.
 * Schritt 1 (lang): neu prüfen und die neuen Bezeichnungen in die übrigen Sprachen übersetzen (KI); Schritt 2: eine neue
 * App installieren bzw. die Ergänzungen über den Änderungsplan ausführen (mit Sicherung, ohne neuen Ausgangsstand).
 *
 * Die Schritte nach dem Datenmodell (B-051 P6b.1b, Nr. 71, Punkt 4) nutzen dieselbe Art mit dem Parameter `step`
 * (AppPartAssistant): Schritt 1 übersetzt die neuen Menüeinträge, Schritt 2 führt den Plan aus.
 *
 * Parameter: session_id, optional step (ohne: Datenmodell), bei einer neuen App optional name und prefix. Ergebnis:
 * app_id, steps, warning.
 */
final readonly class AppModelApplyWork implements LongSteps, WorkType
{
    public const string KEY = 'app_model_apply';

    private const string TRANSLATE = 'translate';

    private const string APPLY = 'apply';

    public function __construct(private AppModelAssistant $assistant, private AppPartAssistant $parts) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('work.types.app_model_apply');
    }

    public function describe(array $parameters): string
    {
        return (string) ($parameters['name'] ?? AssistantSession::query()->whereKey((int) ($parameters['session_id'] ?? 0))->value('title'));
    }

    /** Dauer, die eine KI-Anfrage beim Übersetzen höchstens hat (AI_DESIGNER_TIMEOUT). */
    public static function timeoutSeconds(): int
    {
        return max((int) config('ai.timeout', 120), (int) config('ai.designer_timeout', 900));
    }

    /** Zeit für einen Schritt mit bis zu zwei KI-Anfragen (Korrekturrunde). */
    public function stepSeconds(): int
    {
        return 2 * self::timeoutSeconds() + 60;
    }

    public function prepare(array $parameters): WorkPlan
    {
        return new WorkPlan(['phase' => self::TRANSLATE], 2);
    }

    public function step(WorkStep $step): StepOutcome
    {
        $user = Auth::user();
        $session = AssistantSession::query()->find((int) ($step->parameters['session_id'] ?? 0));

        if (! $user instanceof User || $session === null) {
            throw new BusinessRuleException(__('app_designer.model.errors.no_proposal'));
        }

        $part = filled($step->parameters['step'] ?? null);

        if (($step->state['phase'] ?? self::TRANSLATE) === self::TRANSLATE) {
            config(['ai.timeout' => self::timeoutSeconds()]);
            $prepared = $part ? $this->parts->prepare($user, $session) : $this->assistant->prepare($user, $session);

            return StepOutcome::continue(['phase' => self::APPLY, ...$prepared], 1);
        }

        $definition = (array) ($step->state['definition'] ?? []);
        $warning = $step->state['warning'] ?? null;

        if ($part) {
            $applied = $this->parts->execute($user, $session, $definition);

            return StepOutcome::finished(__('app_design.applied', ['what' => $applied['summary']]), ['app_id' => $session->app_id, 'steps' => $applied['steps'], 'warning' => $warning], 1);
        }

        if ($session->app_id === null) {
            $app = $this->assistant->install($user, $session, $definition, $step->parameters['name'] ?? null, $step->parameters['prefix'] ?? null);

            return StepOutcome::finished(__('app_designer.created', ['app' => $app->getTranslation('name', app()->getLocale())]), ['app_id' => $app->id, 'warning' => $warning], 1);
        }

        $extended = $this->assistant->extend($user, $session, $definition);
        // Was die Person sieht: neue Tabellen und neue Felder vorhandener Tabellen, nicht die technischen Schritte.
        $what = array_filter([
            $extended['tables'] > 0 ? trans_choice('app_design.lines.tables', $extended['tables'], ['count' => $extended['tables']]) : null,
            $extended['fields'] > 0 ? trans_choice('app_design.lines.fields', $extended['fields'], ['count' => $extended['fields']]) : null,
        ]);

        return StepOutcome::finished(__('app_designer.model.extended', ['what' => implode(', ', $what)]), ['app_id' => $session->app_id, 'steps' => $extended['steps'], 'warning' => $warning], 1);
    }
}
