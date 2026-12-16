<?php

declare(strict_types=1);

namespace AntiPatterns\HomemadeFramework\solution;

/**
 * Todas las acciones que ya se han movido, con quien puede entrar en cada una.
 */
class Routes
{
    /** @return array<string, Route> */
    public static function all(OrderController $orders): array
    {
        // El acceso es obligatorio: Route no se puede crear sin decirlo
        return [
            '_orders' => new Route($orders->list(...), Access::Customer),
            'order.show' => new Route($orders->show(...), Access::Customer),
            'order_cancel' => new Route($orders->cancel(...), Access::Customer),
        ];
    }
}
