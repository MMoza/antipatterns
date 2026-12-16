<?php

declare(strict_types=1);

namespace AntiPatterns\DataModeling\solution\ValueObjects;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * CalendarDate - Dia del calendario, sin hora.
 *
 * Solo admite el formato AAAA-MM-DD. Si el texto es ambiguo o el dia no
 * existe, falla al crearla y no dias despues.
 */
final readonly class CalendarDate
{
    private function __construct(
        private DateTimeImmutable $date,
    ) {}

    public static function fromString(string $text): self
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $text, new DateTimeZone('UTC'));

        // El segundo control descarta dias que no existen, como el 2026-02-30
        if ($date === false || $date->format('Y-m-d') !== $text) {
            throw new InvalidArgumentException("Fecha no valida: $text");
        }

        return new self($date);
    }

    public function daysSince(self $other): int
    {
        return (int) $other->date->diff($this->date)->format('%r%a');
    }

    public function toString(): string
    {
        return $this->date->format('Y-m-d');
    }
}
