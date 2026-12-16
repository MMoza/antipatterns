<?php

declare(strict_types=1);

namespace Tests\Naming;

use AntiPatterns\Common\Database;
use PDO;

/** Tienda de prueba con un solo pedido, el 1. */
trait StoreWithOneOrder
{
    private PDO $db;

    protected function setUp(): void
    {
        Database::reset();
        $this->db = Database::getInstance();
        $this->db->exec("CREATE TABLE orders (id INTEGER PRIMARY KEY, status TEXT, note TEXT DEFAULT 'Llamar antes', discount INTEGER DEFAULT 0)");
        $this->db->exec('CREATE TABLE invoices (order_id INTEGER)');
        $this->db->exec('CREATE TABLE action_log (order_id INTEGER, action)');
        $this->db->exec("INSERT INTO orders (id, status) VALUES (1, 'new')");
    }

    protected function tearDown(): void
    {
        Database::reset();
    }

    private function order(): array|false
    {
        return $this->db->query('SELECT * FROM orders WHERE id = 1')->fetch();
    }

    private function invoices(): int
    {
        return $this->db->query('SELECT COUNT(*) FROM invoices')->fetchColumn();
    }

    private function logged(): array
    {
        return $this->db->query('SELECT action FROM action_log')->fetchAll(PDO::FETCH_COLUMN);
    }
}
