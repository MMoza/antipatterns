<?php

declare(strict_types=1);

namespace AntiPatterns\Maintainability\solution;

/**
 * ShipmentService - Precio y etiqueta de un envio.
 *
 * Los tres metodos reciben lo mismo: un Shipment. Un dato nuevo
 * se anade en su clase y estas firmas no cambian.
 */
final class ShipmentService
{
    /** @return array{order_id: int, price: float, label: string} */
    public function createShipment(Shipment $shipment): array
    {
        return [
            'order_id' => $shipment->orderId,
            'price' => $this->calculatePrice($shipment),
            'label' => $this->buildLabel($shipment),
        ];
    }

    public function calculatePrice(Shipment $shipment): float
    {
        $price = $shipment->to->isIsland() ? 9.95 : 4.95;

        if ($shipment->parcel->isHeavy()) {
            $price += 4.00;
        }

        return round($price + $shipment->options->price(), 2);
    }

    public function buildLabel(Shipment $shipment): string
    {
        return implode("\n", [
            'De: ' . $shipment->from->toLine(),
            'Para: ' . $shipment->to->toLine(),
            ...$shipment->options->toLines(),
        ]);
    }
}
