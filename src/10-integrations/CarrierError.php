<?php

declare(strict_types=1);

namespace AntiPatterns\Integrations;

use RuntimeException;

/**
 * CarrierError - La empresa de transporte no ha hecho lo que pedimos.
 */
final class CarrierError extends RuntimeException
{
    private function __construct(
        string $message,
        public readonly bool $temporary,
    ) {
        parent::__construct($message);
    }

    /** El servicio esta caido o saturado. Mas tarde puede funcionar. */
    public static function unavailable(): self
    {
        return new self('Servicio no disponible', temporary: true);
    }

    /** La peticion esta mal. Repetirla da siempre el mismo error. */
    public static function rejected(string $reason): self
    {
        return new self($reason, temporary: false);
    }
}
