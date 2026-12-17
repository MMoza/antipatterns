<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\GiftCards;

use DateTimeImmutable;

/**
 * Las reglas de una tarjeta regalo. Aqui no hay SQL, archivos ni HTML.
 */
final readonly class GiftCard
{
    public function __construct(
        public string $code,
        public float $balance,
        public DateTimeImmutable $expiresAt,
    ) {
    }

    /** Devuelve la tarjeta con el saldo que queda. */
    public function pay(float $amount, DateTimeImmutable $today): self
    {
        // El ultimo dia todavia vale
        if ($today > $this->expiresAt) {
            throw new CardRejected('Esa tarjeta esta caducada');
        }

        if ($amount > $this->balance) {
            throw new CardRejected('No queda saldo suficiente');
        }

        return new self($this->code, $this->balance - $amount, $this->expiresAt);
    }
}
