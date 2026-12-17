<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Pricing;

/**
 * Avisa de lo que pasa. Quien escucha puede cambiar el valor.
 */
class Events
{
    /** @var array<string, list<callable(float): float>> */
    private static array $listeners = [];

    public static function listen(string $event, callable $listener): void
    {
        self::$listeners[$event][] = $listener;
    }

    public static function fire(string $event, float $value): float
    {
        foreach (self::$listeners[$event] ?? [] as $listener) {
            $value = $listener($value);
        }

        return $value;
    }

    public static function reset(): void
    {
        self::$listeners = [];
    }
}
