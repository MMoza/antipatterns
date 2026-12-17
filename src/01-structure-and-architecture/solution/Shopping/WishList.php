<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Shopping;

/**
 * La lista de deseos tambien tiene una lista. Ni reserva ni cobra, porque no sabe hacerlo.
 */
final class WishList
{
    private ProductList $list;

    public function __construct()
    {
        $this->list = new ProductList();
    }

    public function add(string $product, float $price): void
    {
        $this->list->add($product, $price);
    }

    public function remove(string $product): void
    {
        $this->list->remove($product);
    }

    /** @return list<string> */
    public function products(): array
    {
        return array_keys($this->list->all());
    }

    public function shareText(): string
    {
        return 'Me gustaria: ' . implode(', ', $this->products());
    }

    /** El stock se reserva aqui, al pasar al carrito. Si esta agotado, el deseo se queda en la lista. */
    public function moveTo(Cart $cart, string $product): void
    {
        $cart->add($product, $this->list->all()[$product]);
        $this->list->remove($product);
    }
}
