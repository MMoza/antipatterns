<?php

declare(strict_types=1);

namespace AntiPatterns\Integrations;

/**
 * SimulatedClock - Reloj para tests y demos: avanza sin esperar de verdad.
 */
final class SimulatedClock implements Clock
{
    private int $now = 0;

    /** @var list<int> */
    private array $waits = [];

    public function now(): int
    {
        return $this->now;
    }

    public function sleep(int $milliseconds): void
    {
        $this->waits[] = $milliseconds;
        $this->advance($milliseconds);
    }

    public function advance(int $milliseconds): void
    {
        $this->now += $milliseconds;
    }

    /** @return list<int> Esperas que ha pedido el codigo. */
    public function waits(): array
    {
        return $this->waits;
    }
}
