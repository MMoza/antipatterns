<?php

declare(strict_types=1);

namespace AntiPatterns\Maintainability\solution;

/**
 * Shipment - Todo lo necesario para un envio.
 */
final readonly class Shipment
{
    public function __construct(
        public int $orderId,
        public Address $from,
        public Address $to,
        public Parcel $parcel,
        public ShippingOptions $options = new ShippingOptions(),
    ) {}
}
