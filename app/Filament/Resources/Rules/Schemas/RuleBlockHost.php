<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\Schemas;

use App\DynamicData\Formula\FormulaContext;
use App\DynamicData\Schema\FieldType;
use App\Filament\Resources\Rules\Concerns\SyncsRuleDocument;
use App\Filament\Support\ProcessBlocks\BlockHost;
use App\Filament\Support\ProcessBlocks\BlockTables;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Processes\Rules\RuleDocumentForm;
use Closure;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Die Regel als Stelle der gemeinsamen Bausteine (B-261, Nr. 84): Texte aus `rules.ui.form`, Formeln über dem
 * auslösenden Datensatz (RuleFormulaContexts), „ändern“ trifft den Haupt-Datensatz über eine Verknüpfung.
 */
final class RuleBlockHost implements BlockHost
{
    public function text(string $key): string
    {
        return (string) __('rules.ui.form.'.$key);
    }

    public function sync(): Closure
    {
        return static function (mixed $livewire): void {
            if (in_array(SyncsRuleDocument::class, class_uses_recursive($livewire), true)) {
                $livewire->ruleFormChanged();
            }
        };
    }

    public function appId(mixed $livewire): ?int
    {
        return is_object($livewire) && method_exists($livewire, 'ruleAppId') ? $livewire->ruleAppId() : null;
    }

    public function base(mixed $livewire, ?Component $at = null): ?CustomTable
    {
        return is_object($livewire) && method_exists($livewire, 'ruleBaseTable') ? $livewire->ruleBaseTable() : null;
    }

    public function tables(mixed $livewire): array
    {
        return BlockTables::appTables($this->appId($livewire));
    }

    /** Die Grundtabelle bei `set`, sonst die Ziel- bzw. Kind-Tabelle des Schritts. */
    public function valueTarget(Get $get, mixed $livewire, ?Component $at = null): ?CustomTable
    {
        return match ($get('../../type')) {
            RuleDocumentForm::SET => $this->base($livewire),
            RuleDocumentForm::CHILDREN => BlockTables::table($get('../../children')),
            default => BlockTables::table($get('../../table')),
        };
    }

    public function valueContext(mixed $livewire, ?CustomField $target, ?Component $at = null): ?FormulaContext
    {
        $base = $this->base($livewire);

        return $base === null ? null : RuleFormulaContexts::value($base, $this->events($livewire), $target);
    }

    public function conditionContext(mixed $livewire, ?Component $at = null): ?FormulaContext
    {
        return null;
    }

    public function recordTargets(mixed $livewire, ?Component $at = null): array
    {
        return BlockTables::fieldOptions($this->base($livewire), static fn (CustomField $f): bool => $f->valueType() === FieldType::Relation);
    }

    /** Eine Regel hat keine Parameter. */
    public function personParams(mixed $livewire, ?Component $at = null): array
    {
        return [];
    }

    /** Die Zieltabelle ist die Tabelle der Verknüpfung. */
    public function recordTable(mixed $livewire, ?string $record, ?Component $at = null): string
    {
        return (string) ($this->base($livewire)?->fields->firstWhere('name', $record)?->optionsArray()['table'] ?? '');
    }

    public function recordPlaceholder(): ?string
    {
        return null;
    }

    public function starterHelp(): ?string
    {
        return auth()->user()?->can('createPersonal', ProcessDefinition::class) ? (string) __('rules.ui.form.to_starter_help') : null;
    }

    public function starterOnly(mixed $livewire): bool
    {
        return false;
    }

    /** @return list<string> */
    public function events(mixed $livewire): array
    {
        return is_object($livewire) && method_exists($livewire, 'ruleEvents') ? $livewire->ruleEvents() : [];
    }
}
