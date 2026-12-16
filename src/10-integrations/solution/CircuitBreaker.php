<?php

declare(strict_types=1);

namespace AntiPatterns\Integrations\solution;

use AntiPatterns\Integrations\CarrierError;
use AntiPatterns\Integrations\Clock;

/**
 * CircuitBreaker - Tras cinco fallos seguidos, deja de llamar durante 30 segundos.
 *
 * Aqui los fallos se guardan en memoria. Con varios procesos hay que
 * guardarlos en un sitio comun, como una cache compartida.
 */
final class CircuitBreaker
{
    private const MAX_FAILURES = 5;
    private const OPEN_TIME = 30_000;

    private int $failures = 0;
    private int $openUntil = 0;

    public function __construct(
        private readonly Clock $clock,
    ) {}

    public function run(callable $call): mixed
    {
        // Cortado: se responde enseguida, sin llamar
        if ($this->clock->now() < $this->openUntil) {
            throw new CircuitOpen('El transporte no responde. Se intentara mas tarde');
        }

        try {
            $result = $call();
        } catch (CarrierError $error) {
            if ($error->temporary) {
                $this->recordFailure();
            }
            throw $error;
        }

        $this->failures = 0;

        return $result;
    }

    /** Pasados los 30 segundos se prueba una vez. Si falla, se vuelve a cortar. */
    private function recordFailure(): void
    {
        $this->failures++;
        if ($this->failures >= self::MAX_FAILURES) {
            $this->openUntil = $this->clock->now() + self::OPEN_TIME;
        }
    }
}
