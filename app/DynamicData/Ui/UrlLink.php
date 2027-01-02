<?php

declare(strict_types=1);

namespace App\DynamicData\Ui;

use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Support\Translations;
use App\Support\WebAddress;
use Illuminate\Support\HtmlString;

/**
 * Darstellung eines Felds vom Typ URL als Link in einem neuen Tab (B-254, Nr. 123): Linktext des Felds oder die Adresse,
 * in Listen gekürzt mit der vollen Adresse im Tooltip. Ein Wert, der keine sichere Adresse ist, bleibt Text.
 */
final class UrlLink
{
    /** Option des Felds: fester Linktext je Sprache ({sprache: text}), fehlt = die Adresse. */
    public const string TEXT_OPTION = 'link_text';

    public const int MAX_TEXT_LENGTH = 100;

    /** So viele Zeichen einer Adresse zeigt eine Liste. */
    public const int LIST_LENGTH = 40;

    /** Adresse für href; null bei anderen Feldtypen, leeren und unsicheren Werten. */
    public static function href(?CustomField $field, mixed $value): ?string
    {
        return $field?->type === FieldType::Url ? WebAddress::href($value) : null;
    }

    /** Sichtbarer Text: der Linktext nur bei einem Link, sonst der Wert selbst; mit $limit gekürzt. */
    public static function text(CustomField $field, string $value, ?int $limit = self::LIST_LENGTH): string
    {
        $text = self::href($field, $value) === null ? '' : Translations::pick($field->optionsArray()[self::TEXT_OPTION] ?? null);

        if ($text !== '') {
            return $text;
        }

        return $limit === null || mb_strlen($value) <= $limit ? $value : mb_substr($value, 0, $limit - 1).'…';
    }

    /** Volle Adresse als Tooltip, wenn der sichtbare Text sie nicht schon zeigt. */
    public static function tooltip(CustomField $field, mixed $value): ?string
    {
        return ! is_string($value) || $value === '' || self::text($field, $value) === $value ? null : $value;
    }

    /** Link als HTML (maskiert) oder null, wenn der Wert nur als Text erscheinen darf. */
    public static function html(?CustomField $field, mixed $value, ?int $limit = self::LIST_LENGTH): ?HtmlString
    {
        $href = self::href($field, $value);

        if ($field === null || $href === null) {
            return null;
        }

        $text = self::text($field, $href, $limit);

        return new HtmlString('<a href="'.e($href).'" target="_blank" rel="noopener noreferrer" class="saft-url-link"'
            .($text === $href ? '' : ' title="'.e($href).'"').'>'.e($text).'</a>');
    }
}
