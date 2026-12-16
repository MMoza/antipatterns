<?php

declare(strict_types=1);

namespace AntiPatterns\Integrations\solution;

use AntiPatterns\Integrations\CarrierApi;
use AntiPatterns\Integrations\CarrierError;

/**
 * CarrierClient - Todas las llamadas pasan por call(). Nadie mas reintenta.
 */
final class CarrierClient
{
    public function __construct(
        private readonly CarrierApi $api,
        private readonly Retry $retry,
        private readonly CircuitBreaker $breaker,
    ) {}

    public function price(string $postcode): float
    {
        return $this->call(fn(): float => $this->api->price($postcode));
    }

    public function shipOrder(int $orderId): string
    {
        return $this->call(fn(): string => $this->api->label($orderId));
    }

    /** Lo que no sale por una caida queda pendiente para mas tarde. */
    public function shipAll(array $orderIds): array
    {
        $result = ['labels' => [], 'pending' => [], 'rejected' => []];

        foreach ($orderIds as $orderId) {
            try {
                $result['labels'][$orderId] = $this->shipOrder($orderId);
            } catch (CircuitOpen) {
                $result['pending'][] = $orderId;
            } catch (CarrierError $error) {
                $result[$error->temporary ? 'pending' : 'rejected'][] = $orderId;
            }
        }

        return $result;
    }

    /** El unico sitio con reintentos. El corte cuenta cada llamada. */
    private function call(callable $request): mixed
    {
        return $this->retry->run(fn(): mixed => $this->breaker->run($request));
    }
}
