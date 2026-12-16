<?php

declare(strict_types=1);

namespace Tests\Concurrency;

use AntiPatterns\Common\Database;
use PDO;

/** Datos de prueba: la ultima lampara (1), diez tazas (2) y una tarjeta de 50 euros. */
trait Store
{
    private PDO $db;

    protected function tearDown(): void
    {
        Database::reset();
    }

    private function fill(): void
    {
        $this->db->exec('INSERT INTO products (id, price, stock) VALUES (1, 25.0, 1), (2, 10.0, 10)');
        $this->db->exec('INSERT INTO gift_cards (id, amount) VALUES (1, 50.0)');
    }

    private function stock(int $productId): int
    {
        return $this->db->query("SELECT stock FROM products WHERE id = $productId")->fetchColumn();
    }

    private function orders(): int
    {
        return $this->db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    }
}
