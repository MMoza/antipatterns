<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture;

/** Cobros hechos. Los guarda para que los tests y la demo puedan leerlos. */
final class Payments
{
    /** @var list<float> */
    public array $charges = [];

    public function charge(float $amount): void
    {
        $this->charges[] = $amount;
    }
}
