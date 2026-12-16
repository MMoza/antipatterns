<?php

declare(strict_types=1);

namespace AntiPatterns\Common;

use PDO;

/**
 * QueryCounter - Cuenta las consultas preparadas que se ejecutan en una conexion.
 *
 * No cuenta PDO::exec() ni PDO::query(), que no pasan por execute().
 */
final class QueryCounter
{
    /** @var list<string> */
    private array $queries = [];

    public function __construct(PDO $db)
    {
        $db->setAttribute(PDO::ATTR_STATEMENT_CLASS, [CountingStatement::class, [$this]]);
    }

    public function add(string $sql): void
    {
        $this->queries[] = $sql;
    }

    /** Consultas ejecutadas desde el ultimo reset. Con $text, solo las que lo contienen. */
    public function count(string $text = ''): int
    {
        return count(array_filter($this->queries, fn(string $sql): bool => str_contains($sql, $text)));
    }

    public function reset(): void
    {
        $this->queries = [];
    }
}
