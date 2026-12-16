<?php

declare(strict_types=1);

namespace AntiPatterns\DataModeling\solution\ValueObjects;

use InvalidArgumentException;

/**
 * Money - Importe en euros.
 *
 * Guarda centimos enteros, asi que las sumas son exactas. Un importe
 * que no es mayor que cero no llega a existir, salvo Money::zero().
 */
final readonly class Money
{
    private function __construct(
        public int $cents,
    ) {}

    public static function fromAmount(float $amount): self
    {
        $cents = (int) round($amount * 100);

        if ($cents <= 0) {
            throw new InvalidArgumentException('El importe debe ser mayor que cero');
        }

        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function add(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    public function isGreaterThan(self $other): bool
    {
        return $this->cents > $other->cents;
    }

    public function amount(): float
    {
        return $this->cents / 100;
    }
}
