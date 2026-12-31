<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\data\repository;

/**
 * Un pedido con sus reglas. No sabe en que base de datos esta, ni si esta en alguna.
 */
final class Order
{
    public function __construct(
        public readonly int $id,
        public readonly string $customer,
        public readonly float $total,
        private string $status = 'pending',
    ) {
    }

    public function status(): string
    {
        return $this->status;
    }

    public function cancel(): void
    {
        // La regla vive en el objeto, no en una consulta
        if ($this->status === 'shipped') {
            throw new \DomainException('Un pedido enviado ya no se puede cancelar');
        }

        $this->status = 'cancelled';
    }
}
