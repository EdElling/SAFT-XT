<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMessage;
use App\Exceptions\BusinessRuleException;

/**
 * Undurchsichtiger Verweis auf einen Lauf (ARCHITECTURE Nr. 53, B-051 P6a.1a): Das Modell kennt einen Vorschlag bzw. Lauf
 * nur über die Kennung seiner Karte in dieser Sitzung (c1, c2, …), nie über die UUID. SAFT löst sie hier auf.
 */
final class RunReference
{
    /** @throws BusinessRuleException wenn die Karte in der Sitzung nicht vorkommt oder keine Instanz zeigt */
    public static function resolve(AgentContext $context, string $card): string
    {
        $session = $context->session();

        foreach ($session === null ? [] : $session->messages()->where('role', AgentMessage::USER)->get() as $message) {
            foreach ((array) $message->blocks as $block) {
                $meta = (array) ($block['meta']['card'] ?? []);

                if (($meta['id'] ?? null) === $card && is_string($meta['reference']['instance'] ?? null)) {
                    return $meta['reference']['instance'];
                }
            }
        }

        throw new BusinessRuleException("There is no run with the card \"{$card}\" in this conversation.", 'assistant.run_unknown');
    }

    /** @return array<string, mixed> Eingabeschema für die Kennung der Karte */
    public static function schema(): array
    {
        return ['type' => 'string', 'minLength' => 2, 'maxLength' => 16, 'description' => 'card id of the proposal or run, e.g. c3'];
    }
}
