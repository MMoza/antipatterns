<?php

declare(strict_types=1);

namespace AntiPatterns\HomemadeFramework\solution;

use InvalidArgumentException;

/**
 * Traduce lo que llega de fuera y se lo pasa a Orders. No decide nada mas.
 */
class OrderController
{
    public function __construct(private Orders $orders)
    {
    }

    public function list(array $input, int $customerId): array
    {
        return $this->orders->ofCustomer($customerId);
    }

    public function show(array $input, int $customerId): array
    {
        return $this->orders->find($this->orderId($input), $customerId);
    }

    public function cancel(array $input, int $customerId): array
    {
        $orderId = $this->orderId($input);
        $this->orders->cancel($orderId, $customerId);

        return ['cancelled' => $orderId];
    }

    /** El unico sitio que conoce los nombres antiguos. Dentro solo hay un int. */
    private function orderId(array $input): int
    {
        $value = $input['order_id'] ?? $input['id'] ?? $input['pedido'] ?? null;
        $orderId = filter_var($value, FILTER_VALIDATE_INT);

        if ($orderId === false) {
            throw new InvalidArgumentException('Falta el numero de pedido');
        }

        return $orderId;
    }
}
