<?php

declare(strict_types=1);

namespace App\Commands\Messages;

use App\Commands\Command;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\DataLevel;
use App\Commands\Effect;
use App\Commands\TrialMode;
use App\Commands\UndoMode;
use App\DynamicData\Write\WriteContext;
use App\Exceptions\BusinessRuleException;
use App\Models\Role;
use App\Models\User;
use App\Processes\ProcessBudget;
use App\Processes\RecipientSight;
use App\Support\AppLocale;
use App\Support\Bell;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\App;

/**
 * `notify`: Mitteilung in der Glocke (PROCESSES.md §5.2, Familie „Mitteilungen“) an die startende Person, eine Rolle der
 * App und bzw. oder Personen per ID. Wirkung nach aussen: versandt erst nach dem Commit (WriteContext::afterCommit()), im
 * Probelauf gar nicht (`describe`); nicht zurücknehmbar. Titel und Text je Sprache, gewählt nach der Sprache der
 * Empfängerin. Wer einen Datensatz dahinter nicht sehen darf, bekommt nichts (RecipientSight). Zählt gegen die Grenze „Mitteilungen“ einer Instanz.
 */
final class Notify implements Command
{
    public function __construct(private readonly RecipientSight $sight) {}

    public function key(): string
    {
        return 'notify';
    }

    public function label(): string
    {
        return __('commands.notify.label');
    }

    public function describe(array $input): string
    {
        return __('commands.notify.describe', ['title' => self::text($input['title'], App::getLocale())]);
    }

    public function inputSchema(): array
    {
        $text = ['type' => ['string', 'object'], 'description' => 'Text oder Sprache => Text'];

        return [
            'type' => 'object', 'required' => ['to', 'title'], 'additionalProperties' => false,
            'properties' => [
                'to' => [
                    'type' => 'object', 'additionalProperties' => false,
                    'properties' => [
                        'starter' => ['type' => 'boolean', 'description' => 'die Person, die gestartet hat'],
                        'role' => ['type' => 'string', 'description' => 'Name einer Rolle der App'],
                        'users' => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'Personen per ID'],
                    ],
                ],
                'title' => $text,
                'text' => $text,
            ],
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['recipients', 'sent'], 'additionalProperties' => false,
            'properties' => [
                'recipients' => ['type' => 'integer', 'x-data-level' => 1, 'description' => 'Anzahl Empfängerinnen'],
                'withheld' => ['type' => 'integer', 'x-data-level' => 1, 'description' => 'Anzahl Personen ohne Sicht auf den Datensatz, denen nichts zuging; fehlt bei 0'],
                'sent' => ['type' => 'boolean', 'x-data-level' => 0, 'description' => 'false im Probelauf'],
            ],
        ];
    }

    public function effect(): Effect
    {
        return Effect::External;
    }

    public function trial(): TrialMode
    {
        return TrialMode::Describe;
    }

    public function undo(): UndoMode
    {
        return UndoMode::None;
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function authorize(array $input, CommandContext $context): void
    {
        if ($context->effect !== null ? ! $context->effect->covers($this->key(), null) : $context->user === null) {
            throw new AuthorizationException(__('commands.errors.not_declared', ['command' => $this->key(), 'table' => '–']));
        }
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $found = $this->recipients((array) $input['to'], $context);
        $recipients = $this->sight->keep($found, $context->about);
        $withheld = count($found) - count($recipients);

        if (! $context->trial) {
            $context->budget?->charge(ProcessBudget::NOTIFICATIONS, count($recipients));
            $title = $input['title'];
            $text = $input['text'] ?? null;
            WriteContext::afterCommit(static function () use ($recipients, $title, $text): void {
                foreach ($recipients as $user) {
                    self::send($user, $title, $text);
                }
            });
        }

        return new CommandResult(['recipients' => count($recipients), 'sent' => ! $context->trial, ...($withheld > 0 ? ['withheld' => $withheld] : [])]);
    }

    /**
     * @param  array<string, mixed>  $to
     * @return list<User>
     *
     * @throws BusinessRuleException mit Code commands.unknown_role
     */
    private function recipients(array $to, CommandContext $context): array
    {
        $found = [];

        if (($to['starter'] ?? false) && $context->user !== null) {
            $found[$context->user->id] = $context->user;
        }

        if (isset($to['role'])) {
            $role = Role::query()->where('name', $to['role'])->where(fn ($q) => $q->where('app_id', $context->appId)->orWhereNull('app_id'))->first()
                ?? throw new BusinessRuleException(__('commands.errors.unknown_role', ['role' => $to['role']]), 'commands.unknown_role');

            foreach (User::role($role)->get() as $user) {
                $found[$user->id] = $user;
            }
        }

        foreach (User::query()->whereIn('id', array_map('intval', (array) ($to['users'] ?? [])))->get() as $user) {
            $found[$user->id] = $user;
        }

        return array_values(array_filter($found, static fn (User $user): bool => $user->is_active));
    }

    private static function send(User $user, mixed $title, mixed $text): void
    {
        $previous = App::getLocale();

        try {
            $locale = AppLocale::forUser($user);
            App::setLocale($locale);
            $notification = Notification::make()->title(self::text($title, $locale));

            if ($text !== null && self::text($text, $locale) !== '') {
                $notification->body(self::text($text, $locale));
            }

            Bell::send($user, $notification->info());
        } finally {
            App::setLocale($previous);
        }
    }

    /** Text in der Sprache bzw. der ersten der Rückfallkette, die es gibt. */
    private static function text(mixed $text, string $locale): string
    {
        if (! is_array($text)) {
            return (string) $text;
        }

        foreach (AppLocale::chain($locale) as $candidate) {
            if (is_string($text[$candidate] ?? null) && $text[$candidate] !== '') {
                return $text[$candidate];
            }
        }

        $first = reset($text);

        return is_string($first) ? $first : '';
    }
}
