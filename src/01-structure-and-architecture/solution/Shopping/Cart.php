<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Shopping;

use AntiPatterns\StructureAndArchitecture\Payments;
use AntiPatterns\StructureAndArchitecture\Stock;

/**
 * El carrito tiene una lista, y anade lo suyo: reservar, descontar y cobrar.
 */
final class Cart
{
    private ProductList $list;
    private int $discount = 0;

    public function __construct(private Stock $stock, private Payments $payments)
    {
        $this->list = new ProductList();
    }

    public function add(string $product, float $price): void
    {
        $this->stock->reserve($product);
        $this->list->add($product, $price);
    }

    public function remove(string $product): void
    {
        $this->stock->release($product);
        $this->list->remove($product);
    }

    /** @return list<string> */
    public function products(): array
    {
        return array_keys($this->list->all());
    }

    public function applyCoupon(int $percent): void
    {
        $this->discount = $percent;
    }

    public function checkout(): void
    {
        $this->payments->charge(array_sum($this->list->all()) * (100 - $this->discount) / 100);
        $this->list = new ProductList();
    }
}
