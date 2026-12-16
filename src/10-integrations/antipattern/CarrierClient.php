<?php

declare(strict_types=1);

namespace AntiPatterns\Integrations\antipattern;

use AntiPatterns\Integrations\CarrierApi;
use AntiPatterns\Integrations\CarrierError;

/**
 * CarrierClient - Antipatron: Retry Storm.
 *
 * Cuando la empresa de transporte falla, se le pide lo mismo otra vez:
 *
 * - price(): sin limite, sin pausa y con cualquier error
 * - shipOrder(), requestLabel(), send(): cada uno reintenta lo del siguiente
 * - shipAll(): cada pedido vuelve a empezar, aunque el anterior haya fallado
 */
class CarrierClient
{
    private CarrierApi $api;

    public function __construct(CarrierApi $api)
    {
        $this->api = $api;
    }

    // #78 Si el servicio no vuelve, este bucle no termina nunca
    public function price(string $postcode): float
    {
        while (true) {
            try {
                return $this->api->price($postcode);
            } catch (CarrierError $error) {
                // Otra vez, sin esperar y sin mirar que ha fallado
            }
        }
    }

    // #78 Tres intentos, y cada uno hace los tres de requestLabel()
    public function shipOrder(int $orderId): string
    {
        for ($try = 1; ; $try++) {
            try {
                return $this->requestLabel($orderId);
            } catch (CarrierError $error) {
                if ($try === 3) {
                    throw $error;
                }
            }
        }
    }

    private function requestLabel(int $orderId): string
    {
        for ($try = 1; ; $try++) {
            try {
                return $this->send($orderId);
            } catch (CarrierError $error) {
                if ($try === 3) {
                    throw $error;
                }
            }
        }
    }

    private function send(int $orderId): string
    {
        for ($try = 1; ; $try++) {
            try {
                return $this->api->label($orderId);
            } catch (CarrierError $error) {
                if ($try === 3) {
                    throw $error;
                }
            }
        }
    }

    // #78 Veinte pedidos fallan uno detras de otro y nadie para
    public function shipAll(array $orderIds): array
    {
        $labels = [];
        foreach ($orderIds as $orderId) {
            try {
                $labels[$orderId] = $this->shipOrder($orderId);
            } catch (CarrierError $error) {
                $labels[$orderId] = null;
            }
        }

        return $labels;
    }
}
