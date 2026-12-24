<?php

declare(strict_types=1);

namespace think\addons\support;

final class Str
{
    public static function isValidAddonName(string $name): bool
    {
        return preg_match('/^[a-z][a-z0-9_]{0,49}$/', $name) === 1;
    }

    public static function isValidIdentifier(string $value): bool
    {
        return preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $value) === 1;
    }

    public static function isValidController(string $value): bool
    {
        return preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)*$/', $value) === 1;
    }

    public static function controllerClass(string $addon, string $controller): string
    {
        $segments = array_map(static fn (string $part): string => self::studly($part), explode('.', $controller));
        return '\\addons\\' . $addon . '\\controller\\' . implode('\\', $segments);
    }

    public static function studly(string $value): string
    {
        return str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $value)));
    }

    public static function routeName(string $addon, string $rule): string
    {
        return 'addons.' . $addon . '.' . substr(hash('xxh128', $rule), 0, 16);
    }
}
