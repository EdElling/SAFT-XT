<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\Formula\FormulaContext;
use App\Filament\Forms\Components\FormulaEditor;
use App\Models\Menu;
use App\Models\Report;
use App\Processes\Forms\CreatePart;
use App\Processes\Forms\DeletePart;
use App\Processes\Forms\ExportStartPart;
use App\Processes\Forms\FileAttachPart;
use App\Processes\Forms\FileDetachPart;
use App\Processes\Forms\IfPart;
use App\Processes\Forms\ImportStartPart;
use App\Processes\Forms\MailPart;
use App\Processes\Forms\MenuCreatePart;
use App\Processes\Forms\MenuUpdatePart;
use App\Processes\Forms\NotifyPart;
use App\Processes\Forms\RejectPart;
use App\Processes\Forms\ReportCreatePart;
use App\Processes\Forms\ReportDeletePart;
use App\Processes\Forms\ReportRunPart;
use App\Processes\Forms\ReportUpdatePart;
use App\Processes\Forms\SetPart;
use App\Processes\Forms\UpdatePart;
use App\Processes\Forms\WorkStartPart;
use App\Work\WorkRegistry;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * Liste von Schritten aus Bausteinen (B-261, Nr. 84): je Schritt die Art und darunter die Felder ihres Bausteins
 * (ändern, anlegen, löschen, Nachricht, Bedingung mit „dann“ und „sonst“). Eine Bedingung enthält wieder eine solche
 * Liste; welche Arten darin gelten, sagt der Aufruf ($nested). Das Formular der Läufe erlaubt in einer Bedingung nur
 * Befehle, der Blockeditor (P5) gibt dieselbe Liste noch einmal hinein.
 */
final class StepFields
{
    /** Arten, die ein persönlicher Lauf nicht kennt (B-142 P4.4, Nr. 51). */
    private const array NOT_PERSONAL = [MenuCreatePart::TYPE, MenuUpdatePart::TYPE];

    /**
     * @param  list<string>  $types  Arten dieser Liste (BlockPart::type())
     * @param  list<string>  $nested  Arten in den Zweigen einer Bedingung
     */
    public static function repeater(string $name, BlockHost $host, array $types, array $nested = [], ?string $label = null): Repeater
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
            ->schema(self::item($host, $types, $nested));
    }

    /**
     * @param  list<string>  $types
     * @param  list<string>  $nested
     * @return list<Component>
     */
    public static function item(BlockHost $host, array $types, array $nested = []): array
    {
        $has = static fn (string ...$any): bool => array_intersect($any, $types) !== [];

        return array_values(array_filter([
            Hidden::make('id'),
            Select::make('type')
                ->label($host->text('type'))
                // Ein persönlicher Lauf kennt keine Menüs (Nr. 51); ein schon gewählter Wert bleibt sichtbar.
                ->options(static fn (?string $state, mixed $livewire): array => collect($types)
                    ->reject(static fn (string $type): bool => $type !== $state && in_array($type, self::NOT_PERSONAL, true) && $host->starterOnly($livewire))
                    ->mapWithKeys(static fn (string $type): array => [$type => $host->text('types.'.$type)])->all())
                ->required()
                ->live()
                ->afterStateUpdated($host->sync()),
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
            $has(MailPart::TYPE) ? MailFields::make($host, self::is(MailPart::TYPE)) : null,
            $has(UpdatePart::TYPE, CreatePart::TYPE) ? ValuesFields::make($host, self::is(UpdatePart::TYPE, CreatePart::TYPE)) : null,
            $has(IfPart::TYPE) ? Group::make([
                FormulaEditor::make('condition')
                    ->label($host->text('condition'))
                    ->rows(2)
                    ->context(static fn (mixed $livewire): ?FormulaContext => $host->conditionContext($livewire))
                    ->live(debounce: ValuesFields::DEBOUNCE_MS)
                    ->afterStateUpdated($host->sync()),
                self::repeater('then', $host, $nested, [], $host->text('then')),
                self::repeater('else', $host, $nested, [], $host->text('else')),
            ])->visible(self::is(IfPart::TYPE)) : null,
        ]));
    }

    /** @return Closure(Get): bool */
    public static function is(string ...$types): Closure
    {
        return static fn (Get $get): bool => in_array($get('type'), $types, true);
    }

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
            NotifyPart::TYPE, NotifyPart::TASK_TYPE, MailPart::TYPE, RejectPart::TYPE => (string) ($title[app()->getLocale()] ?? reset($title) ?: ''),
            default => '',
        };

        return $host->text('types.'.$state['type']).($detail === '' ? '' : ': '.Str::limit($detail, 80));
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
