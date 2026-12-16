<?php

declare(strict_types=1);

namespace AntiPatterns\Domain\solution;

/**
 * Un descuento pactado con un cliente concreto.
 *
 * Lo decide: el equipo de Ventas, con un acuerdo firmado.
 */
final readonly class AgreementDiscount implements DiscountRule
{
    public function __construct(private int $customerId, private int $percent)
    {
    }

    public function name(): string
    {
        return 'Acuerdo con el cliente';
    }

    public function appliesTo(float $subtotal, int $customerId): bool
    {
        return $customerId === $this->customerId;
    }

    public function percent(): int
    {
        return $this->percent;
    }
}
