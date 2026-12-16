<?php

declare(strict_types=1);

namespace AntiPatterns\Integrations\solution;

use AntiPatterns\Integrations\CarrierError;
use AntiPatterns\Integrations\Clock;

/**
 * Retry - Repite una llamada pocas veces y cada vez mas despacio.
 */
final class Retry
{
    private const MAX_ATTEMPTS = 4;
    private const FIRST_WAIT = 200;

    public function __construct(
        private readonly Clock $clock,
    ) {}

    public function run(callable $call): mixed
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $call();
            } catch (CarrierError $error) {
                // Si la peticion esta mal, repetirla no sirve
                if (!$error->temporary) {
                    throw $error;
                }

                // Al cuarto fallo se deja de intentar
                if ($attempt === self::MAX_ATTEMPTS) {
                    throw $error;
                }

                $this->clock->sleep($this->waitAfter($attempt));
            }
        }
    }

    /**
     * Hasta 200, 400 y 800 ms: el doble cada vez. La parte al azar evita
     * que todos los clientes vuelvan a llamar a la vez.
     */
    private function waitAfter(int $attempt): int
    {
        $longest = self::FIRST_WAIT * 2 ** ($attempt - 1);

        return random_int(intdiv($longest, 2), $longest);
    }
}
