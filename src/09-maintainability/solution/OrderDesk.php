<?php

declare(strict_types=1);

namespace AntiPatterns\Maintainability\solution;

/**
 * OrderDesk - Las mismas llamadas, ahora faciles de leer.
 */
final class OrderDesk
{
    public function __construct(
        private readonly ShipmentService $shipments,
        private readonly Address $store,
    ) {}

    public function shipOrder(array $order): array
    {
        return $this->ship($order, new ShippingOptions());
    }

    public function shipReplacement(array $order): array
    {
        return $this->ship($order, new ShippingOptions());
    }

    public function shipGift(array $order): array
    {
        return $this->ship($order, new ShippingOptions(giftWrap: true));
    }

    public function shipWithNote(array $order, string $note): array
    {
        return $this->ship($order, new ShippingOptions(note: $note));
    }

    /** Los datos del pedido se traducen una sola vez, y por su nombre. */
    private function ship(array $order, ShippingOptions $options): array
    {
        return $this->shipments->createShipment(new Shipment(
            orderId: $order['id'],
            from: $this->store,
            to: new Address(
                name: $order['name'],
                street: $order['street'],
                postalCode: $order['postal_code'],
                city: $order['city'],
            ),
            parcel: new Parcel(
                weight: $order['weight'],
                width: $order['width'],
                height: $order['height'],
                length: $order['length'],
            ),
            options: $options,
        ));
    }
}
