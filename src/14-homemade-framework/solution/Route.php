<?php

declare(strict_types=1);

namespace AntiPatterns\HomemadeFramework\solution;

use Closure;

final readonly class Route
{
    public function __construct(
        public Closure $handler,
        public Access $access,
    ) {
    }
}
