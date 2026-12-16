<?php

declare(strict_types=1);

namespace AntiPatterns\DataModeling\solution;

/**
 * ReturnStatus - Estados posibles de una devolucion.
 *
 * Sustituye a los numeros sueltos. Los nombres, los textos y los cambios
 * permitidos estan en un solo sitio.
 */
enum ReturnStatus: int
{
    case Requested = 1;
    case Approved = 2;
    case Refunded = 3;
    case Rejected = 4;

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Solicitada',
            self::Approved => 'Aprobada',
            self::Refunded => 'Reembolsada',
            self::Rejected => 'Rechazada',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Requested || $this === self::Approved;
    }

    public function canChangeTo(self $next): bool
    {
        return match ($this) {
            self::Requested => $next === self::Approved || $next === self::Rejected,
            self::Approved => $next === self::Refunded,
            self::Refunded, self::Rejected => false,
        };
    }
}
