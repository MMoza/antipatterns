<?php

declare(strict_types=1);

namespace AntiPatterns\Integrations;

final class SystemClock implements Clock
{
    public function now(): int
    {
        return intdiv(hrtime(true), 1_000_000);
    }

    public function sleep(int $milliseconds): void
    {
        usleep($milliseconds * 1000);
    }
}
