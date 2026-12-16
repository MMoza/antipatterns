<?php

declare(strict_types=1);

namespace AntiPatterns\Maintainability\solution;

/**
 * ShippingOptions - Extras del envio.
 *
 * Todos son opcionales. Se indican por su nombre y solo los que hacen falta:
 * new ShippingOptions(giftWrap: true)
 */
final readonly class ShippingOptions
{
    public function __construct(
        public bool $express = false,
        public bool $insured = false,
        public bool $giftWrap = false,
        public ?string $pickupDate = null,
        public ?string $note = null,
    ) {}

    public function price(): float
    {
        return ($this->express ? 3.00 : 0.0)
            + ($this->insured ? 2.50 : 0.0)
            + ($this->giftWrap ? 1.50 : 0.0);
    }

    /** @return string[] */
    public function toLines(): array
    {
        return array_values(array_filter([
            $this->express ? 'Urgente' : null,
            $this->insured ? 'Asegurado' : null,
            $this->giftWrap ? 'Envolver para regalo' : null,
            $this->pickupDate !== null ? "Recogida: $this->pickupDate" : null,
            $this->note !== null ? "Nota: $this->note" : null,
        ]));
    }
}
