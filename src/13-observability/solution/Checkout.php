<?php

declare(strict_types=1);

namespace AntiPatterns\Observability\solution;

use AntiPatterns\Observability\PaymentError;
use AntiPatterns\Observability\PaymentGateway;

/**
 * La misma compra. Cada linea del log dice que ha pasado, en que pedido y en que peticion.
 */
class Checkout
{
    public function __construct(
        private PaymentGateway $payments,
        private Log $log,
    ) {
    }

    /**
     * Cobra el pedido. Devuelve false si el pago falla.
     *
     * @param string $requestId identificador que se crea al recibir la peticion
     */
    public function buy(array $order, string $requestId): bool
    {
        // Todas las lineas de esta compra llevan estos dos datos
        $log = $this->log->with([
            'request_id' => $requestId,
            'order_id' => $order['id'],
        ]);

        $total = $this->total($order['lines']);
        $log->debug('total_calculated', ['total' => $total]);

        try {
            $this->payments->charge($order['card'], $total);
        } catch (PaymentError $error) {
            $log->error('payment_failed', [
                'reason' => $error->getMessage(),
                'total' => $total,
            ]);

            return false;
        }

        $log->info('order_paid', ['total' => $total]);

        return true;
    }

    private function total(array $lines): float
    {
        $total = 0.0;
        foreach ($lines as $line) {
            $total += $line['price'] * $line['units'];
        }

        return $total;
    }
}
