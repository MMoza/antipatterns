<?php

declare(strict_types=1);

namespace AntiPatterns\StateAndCoupling\antipattern\Orders;

/**
 * Ensena como quedaria el pedido envuelto para regalo.
 */
class GiftPreview
{
    public function show(OrderDesk $desk): string
    {
        $products = $desk->products();
        // #9: solo queria ensenarlo, pero lo ha metido en el pedido
        $products[] = 'Papel de regalo';

        return implode(', ', (array) $products);
    }
}
