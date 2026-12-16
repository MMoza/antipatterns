<?php

declare(strict_types=1);

namespace AntiPatterns\Maintainability\antipattern;

/**
 * OrderDesk - Llamadas a createShipment().
 *
 * Dos de estas llamadas tienen un error. PHP no avisa y, al leerlas,
 * es dificil encontrarlo.
 */
class OrderDesk
{
    private ShipmentService $shipments;

    public function __construct(ShipmentService $shipments)
    {
        $this->shipments = $shipments;
    }

    public function shipOrder(array $order): array
    {
        return $this->shipments->createShipment(
            $order['id'],
            'Tienda Atlas',
            'Calle Mayor 1',
            '28013',
            'Madrid',
            $order['name'],
            $order['street'],
            $order['postal_code'],
            $order['city'],
            $order['weight'],
            $order['width'],
            $order['height'],
            $order['length']
        );
    }

    // #34 La ciudad y el codigo postal estan cambiados: los dos son string
    public function shipReplacement(array $order): array
    {
        return $this->shipments->createShipment(
            $order['id'],
            'Tienda Atlas',
            'Calle Mayor 1',
            '28013',
            'Madrid',
            $order['name'],
            $order['street'],
            $order['city'],
            $order['postal_code'],
            $order['weight'],
            $order['width'],
            $order['height'],
            $order['length']
        );
    }

    // #34 Queria papel de regalo, pero el segundo bool es el seguro
    public function shipGift(array $order): array
    {
        return $this->shipments->createShipment(
            $order['id'],
            'Tienda Atlas',
            'Calle Mayor 1',
            '28013',
            'Madrid',
            $order['name'],
            $order['street'],
            $order['postal_code'],
            $order['city'],
            $order['weight'],
            $order['width'],
            $order['height'],
            $order['length'],
            false,
            true
        );
    }

    // #34 Solo interesa la nota, pero hay que rellenar los cuatro huecos anteriores
    public function shipWithNote(array $order, string $note): array
    {
        return $this->shipments->createShipment(
            $order['id'],
            'Tienda Atlas',
            'Calle Mayor 1',
            '28013',
            'Madrid',
            $order['name'],
            $order['street'],
            $order['postal_code'],
            $order['city'],
            $order['weight'],
            $order['width'],
            $order['height'],
            $order['length'],
            false,
            false,
            false,
            null,
            $note
        );
    }
}
