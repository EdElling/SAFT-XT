<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Ai\Agent\Blocks\TextBlock;
use App\Ai\AiConfig;
use App\Ai\AiUsage;
use App\Ai\PersonMenu;
use App\Ai\RecordChoices;
use App\Ai\Tools\ChooseRecordTool;
use App\Ai\Tools\RecordReference;
use App\Apps\AppPermissions;
use App\Apps\CurrentApp;
use App\Commands\Card;
use App\Commands\CardKind;
use App\Documentation\Documentation;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessDefinitions\Tables\ProcessDefinitionsTable;
use App\Models\AssistantSession;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Models\WorkItem;
use App\Settings\AppSettings;
use App\Work\Types\AssistantTurnWork;
use App\Work\WorkService;
use Illuminate\Support\Str;

/**
 * „Assistent · Daten“ (B-051 A1, ARCHITECTURE Nr. 51): Frage annehmen, Sitzung führen und die Runde als Arbeit starten
 * (AssistantTurnWork); Antworten als HTML mit geprüften Links. Verfügbar mit eingerichteter KI, eingeschaltetem
 * Hauptschalter „KI-Assistent“ und dem Recht *KI-Assistent: Daten bearbeiten* in der aktuellen App.
 */
final class DataAssistant
{
    public const int MAX_QUESTION = 2000;

    public function __construct(
        private readonly AiConfig $config,
        private readonly CurrentApp $apps,
        private readonly WorkService $work,
        private readonly PersonMenu $menu,
        private readonly AppSettings $settings,
        private readonly RecordChoices $choices,
    ) {}

    public function availableFor(?User $user): bool
    {
        return $user instanceof User
            && $this->config->configured()
            && $this->settings->ai_assistant_enabled
            && $this->apps->id($user) !== null
            && AppPermissions::current($user, AgentMode::Data->permission());
    }

    /**
     * Frage stellen; ohne Sitzung beginnt eine neue in der aktuellen App. Startet die Runde als Arbeit.
     *
     * @throws BusinessRuleException mit einer Meldung für die Anzeige
     */
    public function ask(User $user, ?AssistantSession $session, string $question): AssistantSession
    {
        $question = trim($question);
        $this->guard($user, $session);

        if ($question === '' || mb_strlen($question) > self::MAX_QUESTION) {
            throw new BusinessRuleException(__($question === '' ? 'assistant.errors.prompt_empty' : 'assistant.errors.prompt_length', ['max' => self::MAX_QUESTION]));
        }

        $session ??= AssistantSession::query()->create([
            'user_id' => $user->getKey(),
            'app_id' => $this->apps->id($user),
            'mode' => AgentMode::Data->value,
            'title' => Str::limit(preg_replace('/\s+/u', ' ', $question) ?? $question, 120),
            'language' => app()->getLocale(),
        ]);

        return $this->turn($user, $session, AgentMessage::userText($question));
    }

    /**
     * Wahl auf einer Auswahlkarte (B-051 P6a.1b, Nr. 53): nur auf der Karte, mit der die letzte Runde endete, und nur
     * einen der Datensätze, die die Karte der Person jetzt zeigt. Das Modell bekommt einen Verweis „r1“; Tabelle und
     * Schlüssel stehen in den Metadaten der Nachricht und gehen nie an den Anbieter.
     *
     * @throws BusinessRuleException mit einer Meldung für die Anzeige
     */
    public function choose(User $user, AssistantSession $session, string $card, int|string $key): AssistantSession
    {
        $this->guard($user, $session);
        $meta = self::openSelection($session)[$card] ?? throw new BusinessRuleException(__('assistant_chat.errors.choice_closed'));
        $table = (string) ($meta['reference']['selection']['table'] ?? '');
        $rows = $this->choices->rows($table, (string) ($meta['reference']['selection']['where'] ?? ''))['rows'];
        $row = collect($rows)->first(static fn (array $row): bool => (string) $row['id'] === (string) $key)
            ?? throw new BusinessRuleException(__('assistant_chat.errors.choice_invalid'));
        $ref = RecordReference::next($session);
        $text = "I chose a record on card {$card}: reference {$ref} (table {$table}).";

        return $this->turn($user, $session, new AgentMessage(AgentMessage::USER, [
            new TextBlock($text, ['choice' => ['card' => $card, 'ref' => $ref, 'table' => $table, 'key' => $row['id']]]),
        ]));
    }

    /**
     * Auswahlkarten, auf denen die Person jetzt wählen kann: die der letzten Nachricht, wenn die Runde mit ihnen endete.
     *
     * @return array<string, array<string, mixed>> Kennung => Karte
     */
    public static function openSelection(AssistantSession $session): array
    {
        $last = $session->messages()->reorder()->latest('id')->first();
        $open = [];

        if ($last === null || $last->role !== AgentMessage::USER) {
            return [];
        }

        foreach ((array) $last->blocks as $block) {
            $card = (array) ($block['meta']['card'] ?? []);

            if (($block['name'] ?? null) === ChooseRecordTool::NAME && ($card['kind'] ?? null) === CardKind::Selection->value && is_string($card['id'] ?? null)) {
                $open[$card['id']] = $card;
            }
        }

        return $open;
    }

    /** @throws BusinessRuleException */
    private function guard(User $user, ?AssistantSession $session): void
    {
        if (! $this->availableFor($user)) {
            throw new BusinessRuleException(__('assistant.errors.not_available'));
        }

        if (($limit = AiUsage::limitMessage($user)) !== null) {
            throw new BusinessRuleException($limit);
        }

        if ($session === null) {
            return;
        }

        if ($session->user_id !== $user->getKey() || $session->app_id !== $this->apps->id($user) || $session->mode !== AgentMode::Data->value) {
            throw new BusinessRuleException(__('assistant.errors.not_available'));
        }

        if ($this->openWork($session) !== null) {
            throw new BusinessRuleException(__('assistant_chat.errors.busy'));
        }

        if (app(AgentLoop::class)->overBudget($session)) {
            throw new BusinessRuleException(__('assistant_chat.errors.budget'));
        }
    }

    /** Nachricht der Person speichern und die Runde als Arbeit starten. */
    private function turn(User $user, AssistantSession $session, AgentMessage $message): AssistantSession
    {
        $session->assistant_messages()->create(['role' => AgentMessage::USER, 'blocks' => $message->toArray()['blocks']]);
        $session->forceFill(['work_item_id' => $this->work->start(AssistantTurnWork::KEY, ['session_id' => $session->id], $user, (int) $this->apps->id($user))->id])->saveQuietly();
        $session->touch();

        return $session;
    }

    /** Laufende Runde der Sitzung, sonst null. */
    public function openWork(AssistantSession $session): ?WorkItem
    {
        return $session->work_item_id === null ? null
            : WorkItem::query()->whereKey($session->work_item_id)->whereIn('status', WorkItem::OPEN)->first();
    }

    /**
     * Antworttext als HTML: Markdown ohne eingebettetes HTML; `[Text](page:<Kennung>)` wird zum Link auf die Seite im
     * heutigen Menü der Person, eine unbekannte Kennung und jeder andere Link zu Text (Nr. 53, wie checkLinks der Hilfe).
     * `[[card:<Kennung>]]` wird die Karte aus einem Werkzeugergebnis der Sitzung, eine unbekannte Kennung fällt weg.
     *
     * @param  array<string, array<string, mixed>>  $cards  Kennung => Karte aus ToolResultBlock::$meta
     */
    public function html(User $user, string $markdown, array $cards = []): string
    {
        $placed = [];
        $markdown = preg_replace_callback('/\[\[card:([A-Za-z0-9_-]+)\]\]/u', static function (array $m) use ($cards, &$placed): string {
            if (! isset($cards[$m[1]])) {
                return '';
            }

            $token = 'SAFTCARD'.count($placed).'Z';
            $placed[$token] = $cards[$m[1]];

            return "\n\n{$token}\n\n";
        }, $markdown) ?? $markdown;

        $paths = [];

        foreach (array_keys($this->menu->entries($user)) as $path) {
            $paths[PersonMenu::key($path)] = $path;
        }

        $markdown = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]*)\)/u', static function (array $m) use ($paths): string {
            $key = str_starts_with($m[2], 'page:') ? substr($m[2], 5) : null;

            return $key !== null && isset($paths[$key]) ? '['.$m[1].']('.$paths[$key].')' : $m[1];
        }, $markdown) ?? $markdown;

        $html = Documentation::markdown($markdown);
        $html = preg_replace('/<a href="(\/[^"]*)"/', '<a href="$1" data-assistant-page', $html) ?? $html;

        foreach ($placed as $token => $card) {
            $rendered = self::card($card);
            $html = str_replace(["<p>{$token}</p>", $token], [$rendered, $rendered], $html);
        }

        return $html;
    }

    /**
     * Auswahlkarte als HTML (B-051 P6a.1b): die Treffer jetzt mit den Rechten der Person; solange gewählt werden kann, je
     * Treffer ein Knopf (AssistantChat::choose), danach die gewählte Zeile hervorgehoben.
     *
     * @param  array<string, mixed>  $card  aus ToolResultBlock::$meta
     */
    public function selectionCard(array $card, bool $active, int|string|null $chosen): string
    {
        $selection = (array) ($card['reference']['selection'] ?? []);

        try {
            $found = $this->choices->rows((string) ($selection['table'] ?? ''), (string) ($selection['where'] ?? ''));
        } catch (BusinessRuleException) {
            $found = null;
        }

        return view('livewire.partials.assistant-selection-card', [
            'id' => (string) ($card['id'] ?? ''),
            'title' => (string) ($card['title'] ?? ''),
            'table' => $found['label'] ?? '',
            'rows' => $found['rows'] ?? [],
            'more' => $found !== null && $found['at_most'] > count($found['rows']),
            'unavailable' => $found === null,
            'active' => $active && $chosen === null,
            'chosen' => $chosen === null ? null : (string) $chosen,
            'chosenLabel' => $chosen === null ? null : $this->choices->labelOf((string) ($selection['table'] ?? ''), $chosen),
        ])->render();
    }

    /**
     * Karte als HTML; der Sprunglink wird jetzt mit den Rechten der Person aufgelöst (Nr. 53), die Zahl ist die von damals.
     * Die Karte eines Laufs zeigt dazu seinen heutigen Zustand; ein Vorschlag verlinkt mit „Ansehen und freigeben“.
     *
     * @param  array<string, mixed>  $card
     */
    private static function card(array $card): string
    {
        $model = Card::fromArray($card);
        $url = $model?->url();
        $status = null;
        $instance = null;

        if ($model?->kind === CardKind::Instance && $url !== null) {
            $instance = ProcessInstance::query()->where('uuid', (string) ($model->reference['instance'] ?? ''))->first();
            // Festgehalten (B-051 P6a.2a): Ein Prozess des Assistenten zeigt den Halt wegen Laufzeit oder Recht.
            $status = $instance?->displayStatus(true);
        }

        return view('livewire.partials.assistant-card', [
            'id' => (string) ($card['id'] ?? ''),
            'title' => (string) ($card['title'] ?? ''),
            'number' => is_int($card['number'] ?? null) ? $card['number'] : null,
            'exact' => (bool) ($card['exact'] ?? true),
            'figures' => array_values(array_filter((array) ($card['figures'] ?? []), fn (mixed $figure): bool => is_array($figure) && is_numeric($figure['value'] ?? null))),
            'url' => $url,
            'status' => $status,
            'statusColor' => $status === null ? null : ProcessDefinitionsTable::color($status),
            // Einmalige Ausführungen räumt SAFT nach ihrer Frist auf (B-275/E2).
            'gone' => $url === null && $model?->kind === CardKind::Instance
                && ! ProcessInstance::query()->where('uuid', (string) ($model->reference['instance'] ?? ''))->exists(),
            'linkLabel' => match (true) {
                $status === ProcessInstance::PROPOSED => __('assistant_chat.cards.review'),
                $model?->kind === CardKind::Instance => __($instance?->isProcess() ? 'assistant_chat.cards.open_process' : 'assistant_chat.cards.open_run'),
                default => __('assistant_chat.cards.open'),
            },
        ])->render();
    }
}
