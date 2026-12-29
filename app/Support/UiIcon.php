<?php

namespace App\Support;

class UiIcon
{
    public static function catalog(): array
    {
        static $catalog;
        return $catalog ??= json_decode(file_get_contents(resource_path('data/ui-icons.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function resolve(string $name): string
    {
        $catalog = self::catalog();
        $name = $catalog['aliases'][$name] ?? $name;
        return isset($catalog['icons'][$name]) ? $name : 'circle-help';
    }

    public static function directional(string $name): bool
    {
        return in_array(self::resolve($name), self::catalog()['directional'], true);
    }
}
