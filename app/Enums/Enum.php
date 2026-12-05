<?php

namespace App\Enums;

use ReflectionClass;

/**
 * Base para enumeraciones compatibles con PHP 8.0 (los enums nativos llegan en 8.1).
 * Cada subclase declara sus valores como constantes y sus etiquetas en labels().
 */
abstract class Enum
{
    /** @var array<string, string[]> */
    private static array $cache = [];

    /** Etiquetas legibles: [valor => etiqueta]. */
    abstract public static function labels(): array;

    /** @return string[] */
    public static function values(): array
    {
        return self::$cache[static::class] ??= array_values((new ReflectionClass(static::class))->getConstants());
    }

    public static function isValid(?string $value): bool
    {
        return in_array($value, static::values(), true);
    }

    public static function label(string $value): string
    {
        return static::labels()[$value] ?? $value;
    }

    /** Regla de validación lista para usar: 'in:a,b,c'. */
    public static function rule(): string
    {
        return 'in:' . implode(',', static::values());
    }
}
