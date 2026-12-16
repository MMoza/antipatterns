<?php

declare(strict_types=1);

namespace AntiPatterns\ErrorHandling\solution;

use AntiPatterns\ErrorHandling\Contracts\Logger;
use AntiPatterns\ErrorHandling\solution\Exceptions\CheckoutException;
use Throwable;

/**
 * CheckoutController - Unico sitio que decide que ve el cliente.
 */
final class CheckoutController
{
    public function __construct(
        private readonly CheckoutService $checkout,
        private readonly Logger $logger,
    ) {}

    /** @return array{status: int, message: string} */
    public function pay(int $orderId, ?string $couponCode, string $today): array
    {
        try {
            $total = $this->checkout->checkout($orderId, $couponCode, $today);

            return ['status' => 200, 'message' => "Pedido confirmado: $total euros"];
        } catch (CheckoutException $error) {
            // Un problema conocido: el cliente puede hacer algo
            return ['status' => 422, 'message' => $error->getMessage()];
        } catch (Throwable $error) {
            // Un fallo nuestro: queda registrado y el cliente no ve los detalles
            $this->logger->error("Fallo al pagar el pedido $orderId", $error);

            return ['status' => 500, 'message' => 'No hemos podido terminar la compra'];
        }
    }
}
