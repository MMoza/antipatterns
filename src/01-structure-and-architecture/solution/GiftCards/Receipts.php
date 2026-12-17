<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\GiftCards;

/**
 * Quien entrega los recibos.
 */
interface Receipts
{
    /** @return bool false si no se ha podido entregar y hay que repetirlo */
    public function deliver(GiftCard $card, float $paid): bool;
}
