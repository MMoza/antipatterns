<?php

declare(strict_types=1);

namespace AntiPatterns\Integrations;

use LogicException;

/**
 * CarrierSimulator - Empresa de transporte simulada para tests y demos.
 *
 * Tarda 10 ms en responder y esta caida hasta el momento que se indique.
 */
final class CarrierSimulator implements CarrierApi
{
    private const RESPONSE_TIME = 10;

    private int $calls = 0;

    public function __construct(
        private readonly SimulatedClock $clock,
        private readonly int $downUntil = 0,
        /** Corta los bucles sin fin de los ejemplos. */
        private readonly int $stopAfter = 10_000,
    ) {}

    public function price(string $postcode): float
    {
        $this->answer();

        if (preg_match('/^\d{5}$/', $postcode) !== 1) {
            throw CarrierError::rejected("El codigo postal \"$postcode\" no existe");
        }

        return 4.95;
    }

    public function label(int $orderId): string
    {
        $this->answer();

        return "ETIQUETA-$orderId";
    }

    public function calls(): int
    {
        return $this->calls;
    }

    private function answer(): void
    {
        if ($this->calls === $this->stopAfter) {
            throw new LogicException("Simulacion parada tras {$this->calls} llamadas");
        }

        $this->calls++;
        $this->clock->advance(self::RESPONSE_TIME);

        if ($this->clock->now() < $this->downUntil) {
            throw CarrierError::unavailable();
        }
    }
}
