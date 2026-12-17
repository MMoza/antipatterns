<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture;

use RuntimeException;

/** Unidades libres de cada producto. */
final class Stock
{
    /** @param array<string, int> $units */
    public function __construct(private array $units)
    {
    }

    public function reserve(string $product): void
    {
        if ($this->available($product) === 0) {
            throw new RuntimeException("$product esta agotado");
        }

        $this->units[$product]--;
    }

    public function release(string $product): void
    {
        $this->units[$product]++;
    }

    public function available(string $product): int
    {
        return $this->units[$product] ?? 0;
    }
}
