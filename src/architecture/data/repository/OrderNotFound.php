<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\data\repository;

use RuntimeException;

final class OrderNotFound extends RuntimeException
{
    public static function withId(int $id): self
    {
        return new self("No existe el pedido {$id}");
    }
}
