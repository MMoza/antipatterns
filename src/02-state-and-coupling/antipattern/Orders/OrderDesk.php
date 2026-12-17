<?php

declare(strict_types=1);

namespace AntiPatterns\StateAndCoupling\antipattern\Orders;

use ArrayObject;

/**
 * Antipatron #9 - Mutable Shared State.
 *
 * Un mostrador que atiende a todos los clientes con las mismas propiedades.
 */
class OrderDesk
{
    // #9: todos los metodos leen y cambian estos datos
    private string $customer = '';
    private ArrayObject $products;
    private int $discount = 0;
    private float $total = 0;

    /** Empieza con otro cliente. */
    public function start(string $customer): void
    {
        $this->customer = $customer;
        $this->products = new ArrayObject();
        $this->total = 0;
        // #9: $discount se anadio mas tarde, y nadie se acordo de limpiarlo aqui
    }

    public function add(string $product, float $price): void
    {
        $this->products[] = $product;
        $this->total += $price;
    }

    public function applyCoupon(int $percent): void
    {
        $this->discount = $percent;
    }

    public function total(): float
    {
        // #9: parece una pregunta, pero vuelve a descontar cada vez
        $this->total = $this->total * (100 - $this->discount) / 100;

        return $this->total;
    }

    /** @return ArrayObject<int, string> */
    public function products(): ArrayObject
    {
        // #9: entrega la lista de verdad. Quien la reciba puede cambiarla
        return $this->products;
    }

    public function summary(): string
    {
        return "{$this->customer}: {$this->total()} euros";
    }
}
