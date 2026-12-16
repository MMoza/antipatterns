<?php

declare(strict_types=1);

namespace AntiPatterns\Maintainability\solution;

/**
 * Parcel - Peso en kilos y medidas en centimetros.
 */
final readonly class Parcel
{
    private const VOLUME_PER_KILO = 5000;
    private const HEAVY_FROM = 5;

    public function __construct(
        public float $weight,
        public float $width,
        public float $height,
        public float $length,
    ) {}

    /** Un paquete grande ocupa sitio aunque pese poco. */
    public function isHeavy(): bool
    {
        $volume = $this->width * $this->height * $this->length;

        return max($this->weight, $volume / self::VOLUME_PER_KILO) > self::HEAVY_FROM;
    }
}
