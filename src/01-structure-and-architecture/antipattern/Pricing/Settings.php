<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Pricing;

/**
 * Valores de toda la aplicacion.
 */
class Settings
{
    private const VALUES = [
        'discount.normal' => 0,
        'discount.gold' => 10,
    ];

    public static function get(string $name): int
    {
        return self::VALUES[$name];
    }
}
