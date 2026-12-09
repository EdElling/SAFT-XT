<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\AiConfig;
use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\Commands\CommandRegistry;
use App\Commands\DataLevel;
use App\Commands\ModelView;

/**
 * Ein lesender Befehl des Katalogs als Werkzeug (ARCHITECTURE Nr. 47, 53, 55; B-051 A1b): Der Befehl läuft über den
 * CommandExecutor als die Person in ihrer App (Rechte und Zeilenrechte, Nr. 56); das Modell sieht nur die Sicht des
 * Projektors (ModelView) mit Höchststufe und Schwelle, die Person die Karte mit der genauen Zahl.
 *
 * Der Name für das Modell ist der Schlüssel des Befehls mit Unterstrich statt Punkt (der Anbieter erlaubt keine Punkte).
 */
abstract class CommandTool implements AgentTool
{
    public function __construct(
        protected readonly CommandExecutor $executor,
        protected readonly CommandRegistry $commands,
        protected readonly ModelView $view,
        protected readonly AiConfig $config,
    ) {}

    /** Schlüssel des Befehls, z. B. „record.count“. */
    abstract public function command(): string;

    /**
     * Zahl für die Karte der Person: genau bzw. „höchstens“; null ohne Zahl.
     *
     * @param  array<string, mixed>  $output  vollständige Ausgabe
     * @return array{0: int|null, 1: bool}
     */
    protected function number(array $output): array
    {
        return [null, true];
    }

    /**
     * Genaue Kennzahlen für die Karte der Person (B-227); leer ohne.
     *
     * @param  array<string, mixed>  $output  vollständige Ausgabe
     * @return list<array{label: string, value: int|float, precision: int|null}>
     */
    protected function figures(array $output): array
    {
        return [];
    }

    public function name(): string
    {
        return str_replace('.', '_', $this->command());
    }

    public function inputSchema(): array
    {
        return $this->commands->get($this->command())->inputSchema();
    }

    public function dataLevel(): DataLevel
    {
        return $this->commands->get($this->command())->dataLevel();
    }

    public function modes(): array
    {
        return [AgentMode::Data];
    }

    public function available(AgentContext $context): bool
    {
        return true;
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $command = $this->commands->get($this->command());
        $result = $this->executor->run($this->command(), $input, CommandContext::person());
        $view = $this->view->project($command, $result->output, $context->maxLevel, $this->config->personalThreshold());
        [$number, $exact] = $this->number($result->output);

        return new ToolOutcome($view, card: $result->card, number: $number, exact: $exact, figures: $this->figures($result->output));
    }
}
