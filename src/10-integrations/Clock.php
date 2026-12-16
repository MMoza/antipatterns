<?php

declare(strict_types=1);

namespace AntiPatterns\Integrations;

/**
 * Clock - Hora y esperas, en milisegundos. Asi los tests no tienen que esperar.
 */
interface Clock
{
    public function now(): int;

    public function sleep(int $milliseconds): void;
}
