<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Shopping;

/**
 * Es igual que antes. Ahora PHP rechaza una WishList antes de cobrar nada.
 */
class AutoCheckout
{
    public function pay(Cart ...$carts): void
    {
        foreach ($carts as $cart) {
            $cart->checkout();
        }
    }
}
