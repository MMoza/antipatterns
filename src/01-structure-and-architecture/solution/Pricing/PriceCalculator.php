<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Pricing;

/**
 * El precio completo, de arriba abajo y en un solo metodo.
 */
final readonly class PriceCalculator
{
    private const SUMMER_SALE = 5.0;

    public function __construct(private bool $summerSale)
    {
    }

    public function price(float $base, CustomerType $customer): float
    {
        // Descuento de cada tipo de cliente, en tanto por ciento
        $discount = match ($customer) {
            CustomerType::Normal => 0,
            CustomerType::Gold => 10,
        };

        $price = $base * (100 - $discount) / 100;

        // La oferta se resta al final, despues del descuento
        return $this->summerSale ? $price - self::SUMMER_SALE : $price;
    }
}
