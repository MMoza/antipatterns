<?php

declare(strict_types=1);

namespace AntiPatterns\Maintainability\antipattern;

/**
 * ShipmentService - Antipatron: Long Parameter List.
 *
 * Para crear un envio hay que pasar 18 datos en el orden exacto:
 *
 * - createShipment(): ocho textos seguidos, faciles de intercambiar
 * - tres bool seguidos: en la llamada solo se lee false, true, false
 * - para usar el ultimo parametro hay que escribir todos los anteriores
 * - los mismos datos se vuelven a pasar a calculatePrice() y buildLabel()
 */
class ShipmentService
{
    // #34 18 parametros: nadie recuerda el orden sin abrir este archivo
    public function createShipment(
        int $orderId,
        string $senderName,
        string $senderStreet,
        string $senderPostalCode,
        string $senderCity,
        string $recipientName,
        string $recipientStreet,
        string $recipientPostalCode,
        string $recipientCity,
        float $weight,
        float $width,
        float $height,
        float $length,
        bool $express = false,
        bool $insured = false,
        bool $giftWrap = false,
        ?string $pickupDate = null,
        ?string $note = null
    ): array {
        $price = $this->calculatePrice(
            $recipientPostalCode,
            $weight,
            $width,
            $height,
            $length,
            $express,
            $insured,
            $giftWrap
        );

        $label = $this->buildLabel(
            $senderName,
            $senderStreet,
            $senderPostalCode,
            $senderCity,
            $recipientName,
            $recipientStreet,
            $recipientPostalCode,
            $recipientCity,
            $express,
            $insured,
            $giftWrap,
            $pickupDate,
            $note
        );

        return ['order_id' => $orderId, 'price' => $price, 'label' => $label];
    }

    // #34 Un dato nuevo del paquete obliga a cambiar la firma y todas las llamadas
    public function calculatePrice(
        string $postalCode,
        float $weight,
        float $width,
        float $height,
        float $length,
        bool $express,
        bool $insured,
        bool $giftWrap
    ): float {
        $isIsland = in_array(substr($postalCode, 0, 2), ['07', '35', '38'], true);
        $price = $isIsland ? 9.95 : 4.95;

        // Un paquete grande ocupa sitio aunque pese poco
        if (max($weight, $width * $height * $length / 5000) > 5) {
            $price += 4.00;
        }
        if ($express) {
            $price += 3.00;
        }
        if ($insured) {
            $price += 2.50;
        }
        if ($giftWrap) {
            $price += 1.50;
        }

        return round($price, 2);
    }

    // #34 Otra vez los mismos datos, uno a uno
    public function buildLabel(
        string $senderName,
        string $senderStreet,
        string $senderPostalCode,
        string $senderCity,
        string $recipientName,
        string $recipientStreet,
        string $recipientPostalCode,
        string $recipientCity,
        bool $express,
        bool $insured,
        bool $giftWrap,
        ?string $pickupDate,
        ?string $note
    ): string {
        $lines = [
            "De: $senderName, $senderStreet, $senderPostalCode $senderCity",
            "Para: $recipientName, $recipientStreet, $recipientPostalCode $recipientCity",
        ];

        if ($express) {
            $lines[] = 'Urgente';
        }
        if ($insured) {
            $lines[] = 'Asegurado';
        }
        if ($giftWrap) {
            $lines[] = 'Envolver para regalo';
        }
        if ($pickupDate !== null) {
            $lines[] = "Recogida: $pickupDate";
        }
        if ($note !== null) {
            $lines[] = "Nota: $note";
        }

        return implode("\n", $lines);
    }
}
