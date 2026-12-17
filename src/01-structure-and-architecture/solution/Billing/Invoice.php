<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Billing;

/**
 * Una factura ya emitida. El constructor solo guarda lo que recibe.
 */
final readonly class Invoice
{
    public function __construct(
        public int $number,
        public string $shop,
        public Order $order,
    ) {
    }

    public function text(): string
    {
        return "{$this->shop}. Factura {$this->number}. Total: {$this->order->total()} euros";
    }
}
