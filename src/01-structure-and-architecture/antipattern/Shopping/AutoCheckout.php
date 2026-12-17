<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Shopping;

/**
 * Paga de una vez varios carritos.
 */
class AutoCheckout
{
    public function pay(Cart ...$carts): void
    {
        foreach ($carts as $cart) {
            // #3: para PHP una WishList es un Cart, asi que llega hasta aqui y falla
            $cart->checkout();
        }
    }
}
