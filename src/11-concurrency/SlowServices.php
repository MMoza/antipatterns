<?php

declare(strict_types=1);

namespace AntiPatterns\Concurrency;

use Fiber;
use RuntimeException;

/**
 * SlowServices - Pagos y almacen simulados para tests y demos.
 *
 * Mientras responden, AtTheSameTime deja avanzar a los demas.
 */
final class SlowServices implements Payments, Warehouse
{
    /** @var array<string, float> Positivo si ha pagado, negativo si ha recibido. */
    private array $charged = [];

    public function __construct(
        private readonly bool $paymentsFail = false,
    ) {}

    public function charge(string $customer, float $amount): void
    {
        $this->wait();

        if ($this->paymentsFail) {
            throw new RuntimeException('Pago rechazado');
        }
        $this->charged[$customer] = ($this->charged[$customer] ?? 0.0) + $amount;
    }

    public function credit(string $customer, float $amount): void
    {
        $this->charge($customer, -$amount);
    }

    public function confirm(int $productId, int $units): void
    {
        $this->wait();
    }

    public function charged(): array
    {
        return $this->charged;
    }

    private function wait(): void
    {
        if (Fiber::getCurrent() !== null) {
            Fiber::suspend();
        }
    }
}
