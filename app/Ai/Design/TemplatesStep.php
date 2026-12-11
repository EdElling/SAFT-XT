<?php

declare(strict_types=1);

namespace App\Ai\Design;

use App\Apps\Update\ChangePlan;
use App\Apps\Update\ChangeStep;
use App\Documents\Templates\TemplateChecker;
use App\Documents\Templates\TemplateFields;
use App\Documents\Templates\TemplateHtml;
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
 * Schritt „Dokumentvorlagen“ (B-051 P6b.1b, APPS.md §7.1.3 Schritt 5, Nr. 71 und 76): neue Vorlagen der App, inaktiv.
 * Den Inhalt schreibt der Vorlagen-Assistent (Werkzeug `template_draft`, B-245): Empfänger, Inhalt, Dateiname und, wenn
 * gewünscht, die E-Mail-Teile. Die Person prüft und aktiviert die Vorlage im Vorlagen-Editor mit einem
 * Beispieldatensatz. Vorhandene Vorlagen ändert der Schritt nicht.
 *
 * Ein Eintrag des Entwurfs ist `{name, table, description, file_field, recipient, body, file_name, email_to,
 * email_subject, email_body, note}`. Einträge ohne `body` (Entwürfe vor B-245) bekommen wie bisher das Grundgerüst `kind`.
 */
final readonly class TemplatesStep implements DesignStep
{
    public const string KEY = 'templates';

    /** Höchstens so viele Vorlagen je Vorschlag. */
    public const int MAX_ITEMS = 5;

    /** Höchstens so viele Zeichen Inhalt je Vorlage im Entwurf. */
    public const int MAX_BODY = 20000;

    /** Teile der E-Mail, die der Vorlagen-Assistent schreibt. */
    public const array MAIL_PARTS = ['email_to', 'email_subject', 'email_body'];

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

            $fileField = filled($item['file_field'] ?? null) ? (string) $item['file_field'] : null;

            if ($fileField !== null && ! in_array($fileField, self::fileFields($table), true)) {
                $problems[] = __('app_design.templates.errors.file_field', ['template' => $name, 'field' => $fileField]);

                continue;
            }

            $content = self::content($item, $table);

            if ($content === null) {
                $problems[] = __('app_design.templates.errors.kind', ['template' => $name, 'kind' => (string) ($item['kind'] ?? '')]);

                continue;
            }

            if (mb_strlen($content['body']) > self::MAX_BODY) {
                $problems[] = __('app_design.templates.errors.body_size', ['template' => $name, 'max' => self::MAX_BODY]);

                continue;
            }

            $errors = $this->checker->check($table, $content['body'], $content['recipient'], $content['file_name'], $content['mail'])['errors'];

            if ($errors !== []) {
                $problems[] = __('app_design.templates.errors.check', ['template' => $name, 'errors' => implode(' · ', array_slice($errors, 0, 3))]);

                continue;
            }

            $definition['documents'][] = [
                'key' => (string) Str::uuid(),
                'name' => $name,
                'table' => $table->name,
                'recipient' => $content['recipient'] === '' ? null : $content['recipient'],
                'body' => $content['body'],
                'file_name' => $content['file_name'],
                'language_field' => null,
                'file_field' => $fileField,
                'email_to' => $content['mail']['email_to'] === '' ? null : $content['mail']['email_to'],
                'email_subject' => $content['mail']['email_subject'] === '' ? null : $content['mail']['email_subject'],
                'email_body' => $content['mail']['email_body'] === '' ? null : $content['mail']['email_body'],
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
     * Inhalt eines Eintrags: vom Vorlagen-Assistenten oder, bei Einträgen ohne `body`, aus dem Grundgerüst; null bei
     * unbekanntem Grundgerüst.
     *
     * @param  array<string, mixed>  $item
     * @return array{recipient: string, body: string, file_name: string, mail: array{email_to: string, email_subject: string, email_body: string}}|null
     */
    public static function content(array $item, CustomTable $table): ?array
    {
        $mail = ['email_to' => '', 'email_subject' => '', 'email_body' => ''];

        if (array_key_exists('body', $item)) {
            foreach (self::MAIL_PARTS as $part) {
                $mail[$part] = trim((string) ($item[$part] ?? ''));
            }

            $body = rtrim(TemplateHtml::format(trim((string) $item['body'])));

            return [
                'recipient' => trim((string) ($item['recipient'] ?? '')),
                // Die Definition verlangt einen Inhalt.
                'body' => $body === '' ? self::EMPTY_BODY : $body."\n",
                'file_name' => filled($item['file_name'] ?? null) ? trim((string) $item['file_name']) : TemplateSkeletons::make(TemplateSkeletons::EMPTY, $table)['file_name'],
                'mail' => $mail,
            ];
        }

        $kind = (string) ($item['kind'] ?? TemplateSkeletons::EMPTY);

        if (! in_array($kind, TemplateSkeletons::KINDS, true)) {
            return null;
        }

        $skeleton = TemplateSkeletons::make($kind, $table);

        return [
            'recipient' => $skeleton['recipient'],
            // Die Definition verlangt einen Inhalt: Das leere Grundgerüst bekommt einen leeren Absatz.
            'body' => $skeleton['body'] === '' ? self::EMPTY_BODY : $skeleton['body'],
            'file_name' => filled($item['file_name'] ?? null) ? trim((string) $item['file_name']) : $skeleton['file_name'],
            'mail' => $mail,
        ];
    }

    /**
     * Kurzbeschreibung des Inhalts für Modell und Seite: Empfänger, Anzahl Platzhalter, Positionen (Abschnitte der
     * Kind-Tabellen; ein Abschnitt eines Felds ist eine Bedingung), E-Mail.
     *
     * @param  array<string, mixed>  $item
     */
    public static function contentSummary(array $item): string
    {
        $body = (string) ($item['body'] ?? '');
        $table = CustomTable::query()->where('name', (string) ($item['table'] ?? ''))->first();
        $children = $table === null ? [] : TemplateFields::children($table);
        preg_match_all('/\{\{\s*([#^\/]?)\s*([\w.]+)/u', $body, $matches, PREG_SET_ORDER);
        $placeholders = [];
        $sections = [];

        foreach ($matches as $match) {
            if ($match[1] === '') {
                $placeholders[$match[2]] = true;
            } elseif ($match[1] === '#' && isset($children[$match[2]])) {
                $sections[$match[2]] = true;
            }
        }

        return implode(' · ', array_filter([
            filled($item['recipient'] ?? null) ? __('app_design.templates.item.recipient', ['recipient' => str_replace("\n", ', ', trim((string) $item['recipient']))]) : __('app_design.templates.item.no_recipient'),
            trans_choice('app_design.templates.item.placeholders', count($placeholders), ['count' => count($placeholders)]),
            $sections === [] ? null : __('app_design.templates.item.sections', ['sections' => implode(', ', array_keys($sections))]),
            filled($item['email_to'] ?? null) ? __('app_design.templates.item.email', ['to' => trim((string) $item['email_to'])]) : null,
        ]));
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
     * Ein Eintrag als Zeile der Seite: „Grundtabelle … · Datei … · Ablage in …“, bei Einträgen ohne Inhalt mit dem
     * Grundgerüst.
     *
     * @param  array<string, mixed>  $item
     */
    public static function itemText(array $item): string
    {
        $table = CustomTable::query()->where('name', (string) ($item['table'] ?? ''))->first();

        return implode(' · ', array_filter([
            __('app_design.templates.item.table', ['table' => $table === null ? (string) ($item['table'] ?? '') : (string) $table->label]),
            array_key_exists('body', $item) ? null : __('documents.templates.kinds.'.(in_array($item['kind'] ?? null, TemplateSkeletons::KINDS, true) ? $item['kind'] : TemplateSkeletons::EMPTY)),
            filled($item['file_name'] ?? null) ? __('app_design.templates.item.file_name', ['name' => (string) $item['file_name']]) : null,
            filled($item['file_field'] ?? null) ? __('app_design.templates.item.file_field', ['field' => (string) $item['file_field']]) : null,
        ]));
    }
}
