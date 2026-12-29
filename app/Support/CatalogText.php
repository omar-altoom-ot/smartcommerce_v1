<?php

namespace App\Support;

class CatalogText
{
    public static function searchTerms(string $query): array
    {
        $dictionary = json_decode(file_get_contents(resource_path('data/catalog-translations.json')), true, flags: JSON_THROW_ON_ERROR);
        $query = mb_strtolower(trim($query));
        return array_keys(array_filter($dictionary, fn ($english) => str_contains(mb_strtolower($english), $query)));
    }

    public static function translate(?string $text, ?string $locale = null, ?string $fallback = null): string
    {
        if (blank($text)) return '';
        static $dictionary;
        $dictionary ??= json_decode(file_get_contents(resource_path('data/catalog-translations.json')), true, flags: JSON_THROW_ON_ERROR);
        $locale ??= app()->getLocale();
        if ($locale === 'ar') {
            return array_search($text, $dictionary, true) ?: $text;
        }

        return $dictionary[$text] ?? (preg_match('/\p{Arabic}/u', $text) ? ($fallback ?? $text) : $text);
    }
}
