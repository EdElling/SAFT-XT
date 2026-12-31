<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\Formula\FormulaContext;
use App\Filament\Forms\Components\FormulaEditor;
use App\Models\Menu;
use App\Models\ProcessDefinition;
use App\Models\Report;
use App\Processes\FixedRecipients;
use App\Processes\Forms\BlockParts;
use App\Processes\Forms\CallPart;
use App\Processes\Forms\CreatePart;
use App\Processes\Forms\Deadline;
use App\Processes\Forms\DeletePart;
use App\Processes\Forms\DocumentPart;
use App\Processes\Forms\EndPart;
use App\Processes\Forms\ExportStartPart;
use App\Processes\Forms\FailPart;
use App\Processes\Forms\FileAttachPart;
use App\Processes\Forms\FileDetachPart;
use App\Processes\Forms\ForeachPart;
use App\Processes\Forms\HumanPart;
use App\Processes\Forms\IfPart;
use App\Processes\Forms\ImportStartPart;
use App\Processes\Forms\MailPart;
use App\Processes\Forms\MenuCreatePart;
use App\Processes\Forms\MenuUpdatePart;
use App\Processes\Forms\NotifyPart;
use App\Processes\Forms\RawPart;
use App\Processes\Forms\RejectPart;
use App\Processes\Forms\RepeatPart;
use App\Processes\Forms\ReportCreatePart;
use App\Processes\Forms\ReportDeletePart;
use App\Processes\Forms\ReportRunPart;
use App\Processes\Forms\ReportUpdatePart;
use App\Processes\Forms\SelectPart;
use App\Processes\Forms\SetPart;
use App\Processes\Forms\UpdatePart;
use App\Processes\Forms\WaitPart;
use App\Processes\Forms\WorkStartPart;
use App\Processes\ProcessFormat;
use App\Processes\SummaryText;
use App\Work\WorkRegistry;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * Liste von Schritten aus Bausteinen (B-261, Nr. 84): je Schritt die Art und darunter die Felder ihres Bausteins
 * (ändern, anlegen, löschen, Nachricht, Bedingung mit „dann“ und „sonst“, im Prozess warten, Aufgabe, wiederholen,
 * Unterprozess, Auswahl, je Treffer). Schritte mit Schritten darin enthalten wieder eine solche Liste; welche Arten
 * darin gelten, sagt die Stelle (StepPlace). Seit B-142 P5.3a (Nr. 99) verschachtelt die Liste bis
 * BlockParts::MAX_DEPTH Ebenen, und ein Block ohne Baustein steht als gesperrter Schritt darin (RawPart).
 */
final class StepFields
{
    /** Arten, die ein persönlicher Lauf nicht kennt (B-142 P4.4, Nr. 51). */
    private const array NOT_PERSONAL = [MenuCreatePart::TYPE, MenuUpdatePart::TYPE];

    /** Arten mit Schritten darin. */
    private const array NESTING = [IfPart::TYPE, WaitPart::TYPE, HumanPart::TYPE, RepeatPart::TYPE, ForeachPart::TYPE];

    /**
     * Liste von Schritten. Die Felder eines Eintrags entstehen erst, wenn es ihn gibt (Closure): So verschachtelt die
     * Liste beliebig tief, ohne dass das Formular alle Ebenen im Voraus baut.
     *
     * @param  StepPlace  $place  Arten dieser Liste und der Listen darin
     */
    public static function repeater(string $name, BlockHost $host, StepPlace $place, ?string $label = null, int $depth = 0): Repeater
    {
        return Repeater::make($name)
            ->label($label)
            ->hiddenLabel($label === null)
            ->addActionLabel($host->text('add_step'))
            ->itemLabel(static fn (array $state): string => self::label($host, $state))
            // Anfangs eingeklappt (Nutzerentscheid 12.12.2026); ein eben hinzugefügter, noch leerer Eintrag bleibt offen.
            ->collapsed(static fn (?Schema $item): bool => filled($item?->getRawState()['type'] ?? null))
            ->reorderable()
            ->defaultItems(0)
            ->live()
            ->afterStateUpdated($host->sync())
            ->extraAttributes(['data-step-list' => $name, 'data-step-depth' => (string) $depth])
            ->schema(static fn (): array => self::item($host, $place, $depth));
    }

    /**
     * @return list<Component>
     */
    public static function item(BlockHost $host, StepPlace $place, int $depth = 0): array
    {
        $types = $place->types;
        $has = static fn (string ...$any): bool => $place->has(...$any);
        $flow = $host instanceof FlowHost ? $host : null;
        // Tiefer zeigt das Formular nicht (BlockParts::MAX_DEPTH): Dort gibt es keine Schritte mit Schritten darin.
        $nests = $depth + 1 < BlockParts::MAX_DEPTH;

        return array_values(array_filter([
            Hidden::make('id'),
            Select::make('type')
                ->label($host->text('type'))
                // Ein persönlicher Lauf kennt keine Menüs (Nr. 51); ein schon gewählter Wert bleibt sichtbar.
                ->options(static fn (?string $state, mixed $livewire): array => $state === RawPart::TYPE ? [RawPart::TYPE => $host->text('types.raw')] : collect($types)
                    ->reject(static fn (string $type): bool => $type !== $state && (
                        (in_array($type, self::NOT_PERSONAL, true) && $host->starterOnly($livewire))
                        || (! $nests && in_array($type, self::NESTING, true))))
                    ->mapWithKeys(static fn (string $type): array => [$type => $host->text('types.'.$type)])->all())
                ->required()
                ->disabled(self::is(RawPart::TYPE))
                // Gesperrt, aber im Zustand: Die Überschrift des Schritts liest die Art (ein gesperrtes Feld fiele sonst heraus).
                ->dehydrated()
                ->live()
                ->afterStateUpdated($host->sync()),
            self::raw($host),
            $has(CreatePart::TYPE) ? CreateFields::make($host, self::is(CreatePart::TYPE), [
                TextInput::make('as')
                    ->label($host->text('create_as'))
                    ->helperText($host->text('create_as_help'))
                    ->maxLength(64)
                    ->live(onBlur: true)
                    ->afterStateUpdated($host->sync()),
            ]) : null,
            ...($has(UpdatePart::TYPE, DeletePart::TYPE, FileAttachPart::TYPE, FileDetachPart::TYPE) ? TargetFields::make($host, self::is(UpdatePart::TYPE, DeletePart::TYPE, FileAttachPart::TYPE, FileDetachPart::TYPE)) : []),
            $has(ReportRunPart::TYPE) && $host instanceof RunHost ? ReportFields::make($host, self::is(ReportRunPart::TYPE)) : null,
            $has(FileAttachPart::TYPE) && $host instanceof RunHost ? FileFields::attach($host, self::is(FileAttachPart::TYPE)) : null,
            $has(FileDetachPart::TYPE) && $host instanceof RunHost ? FileFields::detach($host, self::is(FileDetachPart::TYPE)) : null,
            $has(DocumentPart::TYPE) && $host instanceof RunHost ? DocumentFields::make($host, self::is(DocumentPart::TYPE)) : null,
            $has(ExportStartPart::TYPE) && $host instanceof RunHost ? WorkFields::export($host, self::is(ExportStartPart::TYPE)) : null,
            $has(ImportStartPart::TYPE) && $host instanceof RunHost ? WorkFields::import($host, self::is(ImportStartPart::TYPE)) : null,
            $has(WorkStartPart::TYPE) && $host instanceof RunHost ? WorkFields::work($host, self::is(WorkStartPart::TYPE)) : null,
            $has(ReportCreatePart::TYPE) && $host instanceof RunHost ? StructureFields::reportCreate($host, self::is(ReportCreatePart::TYPE)) : null,
            $has(ReportUpdatePart::TYPE) && $host instanceof RunHost ? StructureFields::reportUpdate($host, self::is(ReportUpdatePart::TYPE)) : null,
            $has(ReportDeletePart::TYPE) && $host instanceof RunHost ? StructureFields::reportDelete($host, self::is(ReportDeletePart::TYPE)) : null,
            $has(MenuCreatePart::TYPE) && $host instanceof RunHost ? StructureFields::menuCreate($host, self::is(MenuCreatePart::TYPE)) : null,
            $has(MenuUpdatePart::TYPE) && $host instanceof RunHost ? StructureFields::menuUpdate($host, self::is(MenuUpdatePart::TYPE)) : null,
            $has(NotifyPart::TYPE) ? NotifyFields::make($host, self::is(NotifyPart::TYPE)) : null,
            $has(NotifyPart::TASK_TYPE) ? NotifyFields::make($host, self::is(NotifyPart::TASK_TYPE), timeout: true) : null,
            $has(NotifyPart::TASK_TYPE) && $host instanceof RunHost ? FlowFields::record($host, 'task_record', 'task_record_help')->visible(self::is(NotifyPart::TASK_TYPE)) : null,
            $has(MailPart::TYPE) ? MailFields::make($host, self::is(MailPart::TYPE)) : null,
            $has(UpdatePart::TYPE, CreatePart::TYPE) ? ValuesFields::make($host, self::is(UpdatePart::TYPE, CreatePart::TYPE)) : null,
            $has(IfPart::TYPE) && $nests ? Group::make([
                FormulaEditor::make('condition')
                    ->label($host->text('condition'))
                    ->rows(2)
                    ->context(static fn (mixed $livewire, Component $component): ?FormulaContext => $host->conditionContext($livewire, $component))
                    ->live(debounce: ValuesFields::DEBOUNCE_MS)
                    ->afterStateUpdated($host->sync()),
                self::repeater('then', $host, $place->branch(), $host->text('then'), $depth + 1),
                self::repeater('else', $host, $place->branch(), $host->text('else'), $depth + 1),
            ])->visible(self::is(IfPart::TYPE)) : null,
            // Bausteine des Prozesses (B-142 P5.3a).
            $flow !== null && $has(WaitPart::TYPE) && $nests ? FlowFields::wait($flow, self::is(WaitPart::TYPE), $place, $depth) : null,
            $flow !== null && $has(HumanPart::TYPE) && $nests ? FlowFields::human($flow, self::is(HumanPart::TYPE), $place, $depth) : null,
            $flow !== null && $has(RepeatPart::TYPE) && $nests ? FlowFields::repeat($flow, self::is(RepeatPart::TYPE), $place, $depth) : null,
            $flow !== null && $has(CallPart::TYPE) ? FlowFields::call($flow, self::is(CallPart::TYPE)) : null,
            $flow !== null && $has(SelectPart::TYPE) ? FlowFields::select($flow, self::is(SelectPart::TYPE)) : null,
            $flow !== null && $has(ForeachPart::TYPE) && $nests ? FlowFields::each($flow, self::is(ForeachPart::TYPE), $place, $depth) : null,
            $flow !== null && $has(FailPart::TYPE) ? FlowFields::fail($flow, self::is(FailPart::TYPE)) : null,
            $flow !== null && $has(EndPart::TYPE) ? FlowFields::end($flow, self::is(EndPart::TYPE)) : null,
        ]));
    }

    /** Gesperrter Schritt (B-142 P5.3a, Nr. 99, RawPart): Hinweis und der Block nur lesend; verschieben und löschen geht. */
    public static function raw(BlockHost $host): Group
    {
        return Group::make([
            Callout::make($host->text('raw_locked'))->warning(),
            Textarea::make('raw')->hiddenLabel()->readOnly()->rows(6)->extraInputAttributes(['style' => 'font-family: ui-monospace, monospace; font-size: .8rem;', 'data-step-raw' => true]),
        ])->visible(self::is(RawPart::TYPE));
    }

    /** @return Closure(Get): bool */
    public static function is(string ...$types): Closure
    {
        return static fn (Get $get): bool => in_array($get('type'), $types, true);
    }

    /** Höchstlänge der Angabe hinter der Art eines Schritts; reicht für Titel mit Platzhaltern (B-298/E1). */
    private const int LABEL_LIMIT = 160;

    /**
     * Beschriftung eines Schritts, auch eingeklappt lesbar: die Art und das Wesentliche (Tabelle und Felder, Bedingung,
     * Titel der Nachricht, Betreff der E-Mail, Meldung beim Verhindern). Auch für die Aktionen der Regeln.
     *
     * @param  array<string, mixed>  $state
     */
    public static function label(BlockHost $host, array $state): string
    {
        if (! is_string($state['type'] ?? null)) {
            return $host->text('new_step');
        }

        $fields = implode(', ', array_filter(array_map(static fn (mixed $row): string => is_array($row) ? (string) ($row['field'] ?? '') : '', (array) ($state['values'] ?? [])), 'filled'));
        $title = array_filter((array) ($state[match ($state['type']) {
            MailPart::TYPE => 'subject',
            RejectPart::TYPE => 'message',
            default => 'title',
        }] ?? []), 'filled');
        $detail = match ($state['type']) {
            CreatePart::TYPE => trim((string) (BlockTables::table($state['table'] ?? null)->label ?? '').($fields === '' ? '' : ' ('.$fields.')')),
            ReportRunPart::TYPE => self::reportLabel($state),
            ExportStartPart::TYPE, ImportStartPart::TYPE => trim((string) (BlockTables::table($state['table'] ?? null)->label ?? '').(filled($state['as'] ?? null) ? ' → @'.$state['as'] : '')),
            WorkStartPart::TYPE => self::workLabel($state),
            ReportCreatePart::TYPE => trim((string) ($state['name'] ?? '').(filled($state['as'] ?? null) ? ' → @'.$state['as'] : '')),
            ReportUpdatePart::TYPE, ReportDeletePart::TYPE => self::reportLabel(['report' => $state['report'] ?? null]),
            MenuCreatePart::TYPE => self::menuLabel($state['label'] ?? null),
            MenuUpdatePart::TYPE => self::menuLabel($state['label'] ?? null, (string) ($state['menu'] ?? '')),
            FileAttachPart::TYPE, FileDetachPart::TYPE => trim((string) ($state['field'] ?? '').(filled($state['name'] ?? null) ? ' ('.$state['name'].')' : '')),
            UpdatePart::TYPE, SetPart::TYPE => $fields,
            IfPart::TYPE => trim((string) ($state['condition'] ?? '')),
            RawPart::TYPE => self::rawLabel($state),
            WaitPart::TYPE => self::waitLabel($host, $state),
            HumanPart::TYPE => trim($host->text('human_kinds.'.(in_array($state['kind'] ?? null, ProcessFormat::HUMAN_KINDS, true) ? $state['kind'] : 'approve')).': '.self::localized($state['title'] ?? null), ': '),
            RepeatPart::TYPE => trim((string) ($state['until'] ?? '')),
            CallPart::TYPE => trim((string) (ProcessDefinition::startTarget(null, $state['process'] ?? null)?->displayName() ?? ($state['process'] ?? '')).(filled($state['as'] ?? null) ? ' → @'.$state['as'] : '')),
            SelectPart::TYPE => trim((string) (BlockTables::table($state['table'] ?? null)->label ?? '').' → @'.(filled($state['as'] ?? null) ? $state['as'] : SelectPart::DEFAULT_AS)),
            ForeachPart::TYPE => filled($state['in'] ?? null) ? '@'.$state['in'] : '',
            FailPart::TYPE => self::localized($state['message'] ?? null),
            DocumentPart::TYPE => (string) ($state['template'] ?? ''),
            NotifyPart::TYPE, NotifyPart::TASK_TYPE, MailPart::TYPE, RejectPart::TYPE => (string) ($title[app()->getLocale()] ?? reset($title) ?: ''),
            default => '',
        };

        $type = $host->text('types.'.$state['type']);

        // Läufe und Prozesse: Empfänger und verschachtelte Schritte stehen auch eingeklappt da; Regeln haben beides anders.
        if (! $host instanceof RunHost) {
            return self::titled($type, $detail);
        }

        return implode(' · ', [self::titled(self::addressed($type, $state), $detail), ...self::branchLabels($host, $state)]);
    }

    /** „2 Schritte“ bzw. mit Schritten in Schritten „3 Schritte, davon 1 verschachtelt“ für die Kurzangabe eines Teils. */
    public static function countLabel(mixed $steps): string
    {
        $top = count(self::steps($steps));
        $all = self::total($steps);
        $text = trans_choice('processes.ui.run_form.summary.steps', $all);

        return $all === $top ? $text : trans_choice('processes.ui.run_form.summary.steps_nested', $all - $top, ['steps' => $text]);
    }

    private static function titled(string $type, string $detail): string
    {
        return $type.($detail === '' ? '' : ': '.Str::limit($detail, self::LABEL_LIMIT));
    }

    /**
     * „Nachricht an die Rolle „Musikschule““ statt „Nachricht an …“; eine Aufgabe für Menschen nennt sie in Klammern. Ohne
     * Empfänger bleibt die Art, wie sie ist.
     *
     * @param  array<string, mixed>  $state
     */
    private static function addressed(string $type, array $state): string
    {
        if (! in_array($state['type'], [NotifyPart::TYPE, NotifyPart::TASK_TYPE, MailPart::TYPE, HumanPart::TYPE], true)) {
            return $type;
        }

        $to = implode(', ', array_filter([
            ($state['starter'] ?? false) ? (string) __('processes.summary.to.starter') : null,
            filled($state['role'] ?? null) ? (string) __('processes.summary.to.role', ['role' => $state['role']]) : null,
            filled($state['user'] ?? null) ? (string) __('processes.summary.to.user', ['user' => $state['user']]) : null,
            implode(', ', FixedRecipients::names(array_map(intval(...), array_filter((array) ($state['users'] ?? []), is_numeric(...))))),
            $state['type'] === MailPart::TYPE && filled($state['address'] ?? null) ? (string) __('processes.summary.to.address', ['address' => $state['address']]) : null,
        ], 'filled'));

        if ($to === '') {
            return $type;
        }

        $text = str_contains($type, '…') ? str_replace('…', $to, $type) : $type.' ('.$to.')';

        return SummaryText::contractLines([['depth' => 0, 'text' => $text]])[0]['text'];
    }

    /**
     * Was in einem Schritt steckt: „Dann: Nachricht an die Rolle „Musikschule““, bei mehreren „Dann: 3 Schritte“.
     *
     * @param  array<string, mixed>  $state
     * @return list<string>
     */
    private static function branchLabels(BlockHost $host, array $state): array
    {
        $labels = [];

        foreach (self::branches($state) as $branch => $title) {
            $steps = self::steps($state[$branch] ?? null);

            if ($steps === []) {
                continue;
            }

            $only = self::total($steps) === 1 ? reset($steps) : null;
            $text = $only === null
                ? trans_choice('processes.ui.run_form.summary.steps', self::total($steps))
                : self::addressed($host->text('types.'.$only['type']), $only);
            $labels[] = $title === null ? $text : $host->text($title).': '.$text;
        }

        return $labels;
    }

    /**
     * Zweige, die das Formular zur Art zeigt, mit dem Schlüssel ihrer Bezeichnung; Reste einer früheren Art zählen nicht.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, string|null>
     */
    private static function branches(array $state): array
    {
        $timeout = filled($state['timeout_mode'] ?? null) ? ['on_timeout' => 'on_timeout'] : [];

        return match ($state['type'] ?? null) {
            IfPart::TYPE => ['then' => 'then', 'else' => 'else_short'],
            WaitPart::TYPE => ($state['mode'] ?? null) === WaitPart::WHEN ? $timeout : [],
            HumanPart::TYPE => $timeout,
            RepeatPart::TYPE => ['steps' => null, 'on_max' => 'on_max'],
            ForeachPart::TYPE => ['steps' => null],
            default => [],
        };
    }

    /** @return array<array-key, array<string, mixed>> Schritte mit gewählter Art; ein eben hinzugefügter zählt noch nicht */
    private static function steps(mixed $steps): array
    {
        return array_filter(is_array($steps) ? $steps : [], static fn (mixed $step): bool => is_array($step) && is_string($step['type'] ?? null) && $step['type'] !== '');
    }

    private static function total(mixed $steps): int
    {
        $total = 0;

        foreach (self::steps($steps) as $step) {
            $total++;

            foreach (array_keys(self::branches($step)) as $branch) {
                $total += self::total($step[$branch] ?? null);
            }
        }

        return $total;
    }

    /** Text der aktuellen Sprache, sonst der erste. */
    private static function localized(mixed $texts): string
    {
        $texts = array_filter(is_array($texts) ? $texts : [], 'filled');

        return (string) ($texts[app()->getLocale()] ?? reset($texts) ?: '');
    }

    /**
     * Was ein gesperrter Schritt ist: Befehl bzw. Art des Blocks, wie sie im JSON stehen.
     *
     * @param  array<string, mixed>  $state
     */
    private static function rawLabel(array $state): string
    {
        $block = RawPart::holds($state) ? RawPart::block($state) : null;

        return is_array($block) ? (string) (is_string($block['command'] ?? null) ? $block['command'] : (is_string($block['block'] ?? null) ? $block['block'] : '')) : '';
    }

    /**
     * „3 Tage“, der Zeitpunkt oder die Bedingung eines Wartepunkts.
     *
     * @param  array<string, mixed>  $state
     */
    private static function waitLabel(BlockHost $host, array $state): string
    {
        return match ($state['mode'] ?? Deadline::DURATION) {
            Deadline::MOMENT => trim((string) ($state['until'] ?? '')),
            WaitPart::WHEN => trim((string) ($state['when'] ?? '')),
            default => trim(($state['amount'] ?? '').' '.$host->text('units.'.(isset(ProcessFormat::WAIT_UNITS[$state['unit'] ?? '']) ? $state['unit'] : 'days'))),
        };
    }

    /**
     * Art der Arbeit und Variable, auch eingeklappt lesbar (B-142 P4.3).
     *
     * @param  array<string, mixed>  $state
     */
    private static function workLabel(array $state): string
    {
        $registry = app(WorkRegistry::class);
        $key = (string) ($state['work'] ?? '');
        $name = $key !== '' && $registry->has($key) ? $registry->labelOf($registry->get($key)) : $key;

        return trim($name.(filled($state['as'] ?? null) ? ' → @'.$state['as'] : ''));
    }

    /** Bezeichnung des Menüeintrags in der aktuellen Sprache; sonst die des bestehenden Eintrags (B-142 P4.4). */
    private static function menuLabel(mixed $label, string $menu = ''): string
    {
        $texts = array_filter(is_array($label) ? $label : [], 'filled');
        $text = (string) ($texts[app()->getLocale()] ?? reset($texts) ?: '');

        if ($text === '' && $menu !== '') {
            $text = (string) (Menu::query()->keyed($menu)->first()->label ?? $menu);
        }

        return $text;
    }

    /**
     * Name der Auswertung und Variable, auch eingeklappt lesbar (B-142 P4.2).
     *
     * @param  array<string, mixed>  $state
     */
    private static function reportLabel(array $state): string
    {
        $report = (string) ($state['report'] ?? '');
        $name = $report === '' ? '' : (string) (Report::query()->keyed($report)->value('name') ?? $report);

        return trim($name.(filled($state['as'] ?? null) ? ' → @'.$state['as'] : ''));
    }
}
