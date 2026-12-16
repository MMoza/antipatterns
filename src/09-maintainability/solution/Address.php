<?php

declare(strict_types=1);

namespace AntiPatterns\Maintainability\solution;

use InvalidArgumentException;

/**
 * Address - Los cuatro datos de una direccion, siempre juntos.
 */
final readonly class Address
{
    private const ISLANDS = ['07', '35', '38'];

    public function __construct(
        public string $name,
        public string $street,
        public string $postalCode,
        public string $city,
    ) {
        if (preg_match('/^\d{5}$/', $postalCode) !== 1) {
            throw new InvalidArgumentException("Codigo postal no valido: $postalCode");
        }
    }

    public function isIsland(): bool
    {
        return in_array(substr($this->postalCode, 0, 2), self::ISLANDS, true);
    }

    public function toLine(): string
    {
        return "$this->name, $this->street, $this->postalCode $this->city";
    }
}
