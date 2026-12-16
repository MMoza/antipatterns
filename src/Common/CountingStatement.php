<?php

declare(strict_types=1);

namespace AntiPatterns\Common;

use PDOStatement;

/**
 * CountingStatement - Avisa al contador cada vez que se ejecuta una consulta.
 */
final class CountingStatement extends PDOStatement
{
    protected function __construct(
        private readonly QueryCounter $counter,
    ) {}

    public function execute(?array $params = null): bool
    {
        $this->counter->add($this->queryString);

        return parent::execute($params);
    }
}
