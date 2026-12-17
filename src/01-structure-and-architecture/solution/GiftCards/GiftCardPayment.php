<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\GiftCards;

use DateTimeImmutable;

/**
 * Los pasos de un pago. Las reglas estan en GiftCard y los detalles, detras de las interfaces.
 */
final class GiftCardPayment
{
    public function __construct(private GiftCards $cards, private Receipts $receipts)
    {
    }

    public function pay(string $code, float $amount, DateTimeImmutable $today): string
    {
        $card = $this->cards->find($code);

        if ($card === null) {
            return 'Esa tarjeta no existe';
        }

        try {
            $card = $card->pay($amount, $today);
        } catch (CardRejected $rejection) {
            return $rejection->getMessage();
        }

        $this->cards->save($card);

        // El pago ya esta hecho: un recibo que falla se repite, no se convierte en un error
        return $this->receipts->deliver($card, $amount)
            ? 'Pago hecho'
            : 'Pago hecho. Te enviaremos el recibo mas tarde';
    }
}
