<?php

declare(strict_types=1);

namespace AntiPatterns\Observability;

use Fiber;

/** Simula el servicio de pagos. Mientras responde, se atiende a otro cliente. */
class PaymentGateway
{
    /** @param list<string> $failingCards tarjetas con las que el servicio no responde */
    public function __construct(private array $failingCards = [])
    {
    }

    public function charge(string $card, float $amount): void
    {
        if (Fiber::getCurrent() !== null) {
            Fiber::suspend();
        }
        if (in_array($card, $this->failingCards, true)) {
            throw new PaymentError('El banco no responde');
        }
    }
}
