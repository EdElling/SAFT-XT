<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMessage;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantSession;

/**
 * Undurchsichtiger Verweis auf einen gewählten Datensatz (ARCHITECTURE Nr. 53, B-051 P6a.1b): Wählt die Person auf einer
 * Auswahlkarte, bekommt das Modell nur „r1“, „r2“, … dieser Sitzung; Tabelle und Schlüssel stehen in den Metadaten der
 * Nachricht der Person und gehen nie an den Anbieter. SAFT löst den Verweis hier auf, beim Vorschlagen bindet er den
 * Parameter „Datensatz“.
 */
final class RecordReference
{
    /**
     * Alle Wahlen der Sitzung, die letzte Wahl je Verweis gilt.
     *
     * @return array<string, array{card: string, ref: string, table: string, key: int|string}> Verweis => Wahl
     */
    public static function choices(?AssistantSession $session): array
    {
        $choices = [];

        foreach ($session === null ? [] : $session->messages()->where('role', AgentMessage::USER)->get() as $message) {
            foreach ((array) $message->blocks as $block) {
                $choice = (array) ($block['meta']['choice'] ?? []);

                if (is_string($choice['ref'] ?? null) && is_string($choice['table'] ?? null) && (is_int($choice['key'] ?? null) || is_string($choice['key'] ?? null))) {
                    $choices[$choice['ref']] = ['card' => (string) ($choice['card'] ?? ''), 'ref' => $choice['ref'], 'table' => $choice['table'], 'key' => $choice['key']];
                }
            }
        }

        return $choices;
    }

    /**
     * @return array{card: string, ref: string, table: string, key: int|string}
     *
     * @throws BusinessRuleException wenn die Person in dieser Sitzung so nicht gewählt hat
     */
    public static function resolve(AgentContext $context, string $ref): array
    {
        return self::choices($context->session())[$ref]
            ?? throw new BusinessRuleException("There is no chosen record \"{$ref}\" in this conversation; show a card with choose_record.", 'assistant.record_unknown');
    }

    /** Nächster freier Verweis der Sitzung. */
    public static function next(AssistantSession $session): string
    {
        return 'r'.(count(self::choices($session)) + 1);
    }

    /** @return array<string, mixed> Eingabeschema für den Verweis */
    public static function schema(): array
    {
        return ['type' => 'string', 'pattern' => '^r[0-9]{1,4}$', 'description' => 'reference of a record the person chose on a selection card, e.g. r1'];
    }
}
