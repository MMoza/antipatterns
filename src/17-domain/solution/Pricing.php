<?php

declare(strict_types=1);

namespace AntiPatterns\Domain\solution;

/**
 * El unico sitio que calcula precios. Lo usan el carrito y la caja.
 */
class Pricing
{
    /** @param list<DiscountRule> $rules se aplican en este orden */
    public function __construct(private array $rules)
    {
    }

    /** Todas las reglas de la tienda, juntas y a la vista. */
    public static function ofTheShop(): self
    {
        return new self([
            new LargeOrderDiscount(),
            new AgreementDiscount(customerId: 42, percent: 10),
        ]);
    }

    public function price(float $subtotal, int $customerId): Price
    {
        $total = $subtotal;
        $reasons = [];

        foreach ($this->rules as $rule) {
            if ($rule->appliesTo($subtotal, $customerId)) {
                $total = $total * (100 - $rule->percent()) / 100;
                $reasons[] = "{$rule->name()}: -{$rule->percent()} %";
            }
        }

        return new Price($total, $reasons);
    }
}
