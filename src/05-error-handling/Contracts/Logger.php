<?php

declare(strict_types=1);

namespace AntiPatterns\ErrorHandling\Contracts;

use Throwable;

interface Logger
{
    public function error(string $message, Throwable $error): void;
}
