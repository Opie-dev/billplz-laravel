<?php

declare(strict_types=1);

namespace Billplz\Laravel;

/**
 * Environment lookup for published Laravel config files.
 *
 * Avoids the global {@see env()} helper, which is only defined after the framework loads helpers
 * and is invisible to many static analyzers when editing this package in isolation.
 */
final class ConfigHelper
{
    public static function env(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $_ENV)) {
            return $_ENV[$key];
        }

        $value = getenv($key);

        return $value !== false ? $value : $default;
    }
}
