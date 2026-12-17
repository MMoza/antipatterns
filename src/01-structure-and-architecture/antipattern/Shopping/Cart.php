<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Shopping;

use AntiPatterns\StructureAndArchitecture\Payments;
use AntiPatterns\StructureAndArchitecture\Stock;

/**
 * El carrito de la compra, con una unidad de cada producto.
 */
class Cart
{
    /** @var array<string, float> precio de cada producto */
    protected array $products = [];
    protected int $discount = 0;

    public function __construct(protected Stock $stock, protected Payments $payments)
    {
    }

    public function add(string $product, float $price): void
    {
        // Se reserva para que nadie lo compre mientras pagas
        $this->stock->reserve($product);
        $this->products[$product] = $price;
    }

    public function remove(string $product): void
    {
        $this->stock->release($product);
        unset($this->products[$product]);
    }

    /** @return list<string> */
    public function products(): array
    {
        return array_keys($this->products);
    }

    public function applyCoupon(int $percent): void
    {
        $this->discount = $percent;
    }

    public function checkout(): void
    {
        $this->payments->charge(array_sum($this->products) * (100 - $this->discount) / 100);
        $this->products = [];
    }
}
