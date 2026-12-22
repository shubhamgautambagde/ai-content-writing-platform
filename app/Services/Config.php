<?php
declare(strict_types=1);

namespace App\Services;

class Config
{
    private static array $items = [];

    public static function load(string $example, ?string $local): void
    {
        $base = is_file($example) ? require $example : [];
        $overrides = ($local && is_file($local)) ? require $local : [];
        self::$items = array_replace_recursive($base, $overrides);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $parts = explode('.', $key);
        $value = self::$items;
        foreach ($parts as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }

    public static function set(string $key, mixed $value): void
    {
        $parts = explode('.', $key);
        $ref = &self::$items;
        foreach ($parts as $part) {
            if (!isset($ref[$part]) || !is_array($ref[$part])) {
                $ref[$part] = [];
            }
            $ref = &$ref[$part];
        }
        $ref = $value;
        unset($ref);
    }

    public static function all(): array
    {
        return self::$items;
    }
}
