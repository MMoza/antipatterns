<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Billing;

use AntiPatterns\Common\Database;
use PDO;
use RuntimeException;

/**
 * Antipatron #4 - Constructor Heavy.
 *
 * Crear la factura ya conecta, busca y guarda, aunque solo quieras ver el total.
 */
class Invoice
{
    private PDO $db;
    private array $shop;
    private int $number;
    private array $order;

    public function __construct(int $orderId)
    {
        // Conectar. #4: desde fuera no se ve que hace falta una base de datos
        $this->db = Database::getInstance();

        // Datos de la tienda
        $this->shop = $this->run('SELECT name FROM shop')->fetch();

        // #4: cada new gasta un numero de factura
        $this->run('UPDATE counters SET last_invoice = last_invoice + 1');
        $this->number = $this->run('SELECT last_invoice FROM counters')->fetchColumn();

        // Buscar el pedido
        $order = $this->run('SELECT * FROM orders WHERE id = ?', [$orderId])->fetch();

        if (!$order) {
            // #4: no hay factura, pero el numero ya esta gastado
            throw new RuntimeException("No existe el pedido $orderId");
        }

        $this->order = $order;
    }

    public function total(): float
    {
        $subtotal = $this->order['price'] * $this->order['quantity'];

        return round($subtotal * (100 + $this->order['tax']) / 100, 2);
    }

    public function text(): string
    {
        return "{$this->shop['name']}. Factura {$this->number}. Total: {$this->total()} euros";
    }

    private function run(string $sql, array $values = []): \PDOStatement
    {
        $query = $this->db->prepare($sql);
        $query->execute($values);

        return $query;
    }
}
