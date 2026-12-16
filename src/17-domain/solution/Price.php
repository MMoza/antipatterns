<?php

declare(strict_types=1);

namespace AntiPatterns\Domain\solution;

/** Lo que hay que pagar y por que. */
final readonly class Price
{
    /** @param list<string> $reasons los descuentos aplicados */
    public function __construct(public float $total, public array $reasons)
    {
    }
}
