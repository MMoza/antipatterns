<?php

declare(strict_types=1);

namespace AntiPatterns\Observability\antipattern;

use AntiPatterns\Observability\LogFile;
use AntiPatterns\Observability\PaymentError;
use AntiPatterns\Observability\PaymentGateway;

/**
 * Antipatron #88 - Log-and-Pray.
 *
 * Escribe mucho en el log, pero cuando algo falla no se puede saber que ha pasado.
 */
class Checkout
{
    public function __construct(
        private PaymentGateway $payments,
        private LogFile $log,
    ) {
    }

    /** Cobra el pedido. Devuelve false si el pago falla. */
    public function buy(array $order): bool
    {
        $this->log->write('INFO: inicio del proceso');

        // #88: el pedido entero en cada compra, con la tarjeta incluida
        $this->log->write('DEBUG: pedido = ' . print_r($order, true));

        $total = 0.0;
        foreach ($order['lines'] as $line) {
            $total += $line['price'] * $line['units'];
            $this->log->write("valor de total = $total");
        }

        try {
            $this->payments->charge($order['card'], $total);
        } catch (PaymentError) {
            // #88: no dice que pedido ni que error
            $this->log->write('ERROR: algo ha fallado');

            return false;
        }

        // #88: el nivel es solo texto, y esta linea tambien contiene ERROR
        $this->log->write('Fin del proceso. ERROR: no');

        return true;
    }
}
