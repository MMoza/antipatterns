<?php

declare(strict_types=1);

namespace AntiPatterns\Domain\antipattern;

/**
 * Antipatron #99 - Business Rules by Convention.
 *
 * Las reglas del negocio son numeros sueltos. Nadie sabe de donde salen.
 */
class Checkout
{
    public function total(array $order): float
    {
        $total = $order['subtotal'];

        // #99: por que 5000? por que un 5 %? quien lo decidio?
        if ($total > 5000) {
            $total *= 0.95;
        }

        // Acordado por telefono
        if ($order['customer_id'] === 42) {
            $total *= 0.9;
        }

        // Solo sale un numero: no dice que descuentos lleva
        return $total;
    }

    /** Este 5000 no tiene nada que ver: son gramos. */
    public function shipping(int $weight): float
    {
        return $weight > 5000 ? 12.0 : 5.0;
    }
}
