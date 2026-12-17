<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\GiftCards;

/**
 * Donde estan las tarjetas. Las reglas no necesitan saber si es una tabla o un archivo.
 */
interface GiftCards
{
    public function find(string $code): ?GiftCard;

    public function save(GiftCard $card): void;
}
