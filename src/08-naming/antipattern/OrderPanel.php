<?php

declare(strict_types=1);

namespace AntiPatterns\Naming\antipattern;

/**
 * OrderPanel - Los botones de la pantalla de un pedido.
 *
 * Los tres dicen "Hecho" y ninguno hace lo que promete.
 */
class OrderPanel
{
    private ActionRunner $runner;

    public function __construct(ActionRunner $runner)
    {
        $this->runner = $runner;
    }

    // #74 La factura es la accion 12. La 21 borra el pedido
    public function sendInvoice(int $orderId): string
    {
        $this->runner->run(21, ['id' => $orderId]);

        return 'Hecho';
    }

    // #74 El cupon es el segundo 30, asi que se ejecuta el primero
    public function applyCoupon(int $orderId): string
    {
        $this->runner->run(30, ['id' => $orderId, 'percent' => 10]);

        return 'Hecho';
    }

    // #74 La accion 13 no existe
    public function archive(int $orderId): string
    {
        $this->runner->run(13, ['id' => $orderId]);

        return 'Hecho';
    }
}
