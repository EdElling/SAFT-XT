<?php

declare(strict_types=1);

namespace App\Ai\Design;

use App\Apps\Update\ChangePlan;
use App\Apps\Update\ChangeStep;
use App\Documents\Templates\TemplateChecker;
use App\Documents\Templates\TemplateFields;
use App\Documents\Templates\TemplateSkeletons;
use App\DynamicData\Files\FileKinds;
use App\DynamicData\Schema\FieldType;
use App\Models\App;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DocumentTemplate;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Schritt „Dokumentvorlagen“ (B-051 P6b.1b, APPS.md §7.1.3 Schritt 5, Nr. 71): neue Vorlagen der App als Hülle – Name,
 * Grundtabelle, Grundgerüst (wie bei der Wahl der Tabelle im Formular), Dateiname und Ablagefeld, inaktiv. Den Inhalt
 * macht die Person im Vorlagen-Editor (dort auch mit dessen Assistenten). Vorhandene Vorlagen ändert der Schritt nicht.
 *
 * Ein Eintrag des Entwurfs ist `{name, table, kind, file_name, file_field}`.
 */
final readonly class TemplatesStep implements DesignStep
{
    public const string KEY = 'templates';

    /** Höchstens so viele Vorlagen je Vorschlag. */
    public const int MAX_ITEMS = 5;

    /** Inhalt der Hülle mit dem Grundgerüst „leer“. */
    public const string EMPTY_BODY = '<p></p>';

    public function __construct(private TemplateChecker $checker) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function permission(): string
    {
        return 'documents.manage';
    }

    public function merge(array $definition, array $items, App $app, User $user): array
    {
        if ($items === []) {
            return ['definition' => $definition, 'problems' => [__('app_design.templates.errors.empty')]];
        }

        $problems = [];

        if (count($items) > self::MAX_ITEMS) {
            $problems[] = __('app_design.templates.errors.too_many', ['max' => self::MAX_ITEMS]);
        }

        $taken = DocumentTemplate::query()->where('app_id', $app->id)->pluck('name')->map(static fn (mixed $n): string => mb_strtolower((string) $n))->flip()->all();
        $tables = CustomTable::query()->where('app_id', $app->id)->where('is_active', true)->with('fields')->get()->keyBy('name');
        $sort = (int) collect((array) ($definition['documents'] ?? []))->max('sort_order');
        $seen = [];

        foreach ($items as $item) {
            $name = trim((string) ($item['name'] ?? ''));

            if ($name === '' || mb_strlen($name) > 150) {
                $problems[] = __('app_design.templates.errors.name', ['template' => $name === '' ? '?' : $name]);

                continue;
            }

            if (isset($seen[mb_strtolower($name)]) || isset($taken[mb_strtolower($name)])) {
                $problems[] = __('app_design.templates.errors.name_taken', ['template' => $name]);

                continue;
            }

            $seen[mb_strtolower($name)] = true;
            $table = $tables->get((string) ($item['table'] ?? ''));

            if ($table === null) {
                $problems[] = __('app_design.templates.errors.table', ['template' => $name, 'table' => (string) ($item['table'] ?? '')]);

                continue;
            }

            $kind = (string) ($item['kind'] ?? TemplateSkeletons::EMPTY);

            if (! in_array($kind, TemplateSkeletons::KINDS, true)) {
                $problems[] = __('app_design.templates.errors.kind', ['template' => $name, 'kind' => $kind]);

                continue;
            }

            $fileField = filled($item['file_field'] ?? null) ? (string) $item['file_field'] : null;

            if ($fileField !== null && ! in_array($fileField, self::fileFields($table), true)) {
                $problems[] = __('app_design.templates.errors.file_field', ['template' => $name, 'field' => $fileField]);

                continue;
            }

            $skeleton = TemplateSkeletons::make($kind, $table);
            // Die Definition verlangt einen Inhalt: Das leere Grundgerüst bekommt einen leeren Absatz.
            $skeleton['body'] = $skeleton['body'] === '' ? self::EMPTY_BODY : $skeleton['body'];
            $fileName = filled($item['file_name'] ?? null) ? trim((string) $item['file_name']) : $skeleton['file_name'];
            $errors = $this->checker->check($table, $skeleton['body'], $skeleton['recipient'], $fileName)['errors'];

            if ($errors !== []) {
                $problems[] = __('app_design.templates.errors.check', ['template' => $name, 'errors' => implode(' · ', array_slice($errors, 0, 3))]);

                continue;
            }

            $definition['documents'][] = [
                'key' => (string) Str::uuid(),
                'name' => $name,
                'table' => $table->name,
                'recipient' => $skeleton['recipient'] === '' ? null : $skeleton['recipient'],
                'body' => $skeleton['body'],
                'file_name' => $fileName,
                'language_field' => null,
                'file_field' => $fileField,
                'email_to' => null,
                'email_subject' => null,
                'email_body' => null,
                'email_reply_to' => null,
                'qr_bill' => null,
                'formats' => DocumentTemplate::FORMAT_PDF,
                'is_active' => false,
                'sort_order' => $sort += 10,
            ];
        }

        return ['definition' => $definition, 'problems' => array_values(array_unique($problems))];
    }

    public function allows(ChangeStep $step): bool
    {
        return $step->kind === 'document' && $step->action === ChangeStep::CREATE && ($step->target['is_active'] ?? true) === false;
    }

    public function authorize(ChangePlan $plan, App $app, User $user): void {}

    public function summary(array $items): string
    {
        return trans_choice('app_design.lines.templates', count($items), ['count' => count($items)]);
    }

    /**
     * Dateifelder der Tabelle, in die ein PDF abgelegt werden kann (wie im Formular der Vorlage).
     *
     * @return list<string>
     */
    public static function fileFields(CustomTable $table): array
    {
        return TemplateFields::fields($table)
            ->filter(static fn (CustomField $f): bool => $f->valueType() === FieldType::File
                && (($kinds = (array) ($f->optionsArray()['kinds'] ?? [])) === [] || array_intersect(['pdf', FileKinds::ANY], $kinds) !== []))
            ->map(static fn (CustomField $f): string => $f->name)->values()->all();
    }

    /**
     * Ein Eintrag als Zeile der Seite: „Grundtabelle … · Brief · Datei … · Ablage in …“.
     *
     * @param  array<string, mixed>  $item
     */
    public static function itemText(array $item): string
    {
        $table = CustomTable::query()->where('name', (string) ($item['table'] ?? ''))->first();

        return implode(' · ', array_filter([
            __('app_design.templates.item.table', ['table' => $table === null ? (string) ($item['table'] ?? '') : (string) $table->label]),
            __('documents.templates.kinds.'.(in_array($item['kind'] ?? null, TemplateSkeletons::KINDS, true) ? $item['kind'] : TemplateSkeletons::EMPTY)),
            filled($item['file_name'] ?? null) ? __('app_design.templates.item.file_name', ['name' => (string) $item['file_name']]) : null,
            filled($item['file_field'] ?? null) ? __('app_design.templates.item.file_field', ['field' => (string) $item['file_field']]) : null,
        ]));
    }
}
