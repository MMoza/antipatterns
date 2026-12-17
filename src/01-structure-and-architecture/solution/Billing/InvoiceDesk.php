<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Billing;

use PDO;
use PDOStatement;
use RuntimeException;

/**
 * Busca pedidos y emite facturas. La conexion se pide en el constructor, a la vista.
 */
final class InvoiceDesk
{
    public function __construct(private PDO $db)
    {
    }

    public function findOrder(int $orderId): Order
    {
        $row = $this->run('SELECT * FROM orders WHERE id = ?', [$orderId])->fetch();

        if (!$row) {
            throw new RuntimeException("No existe el pedido $orderId");
        }

        return new Order($row['id'], $row['price'], $row['quantity'], $row['tax']);
    }

    /** Emite la factura. El numero se gasta al final, cuando ya no falta nada. */
    public function issue(int $orderId): Invoice
    {
        $order = $this->findOrder($orderId);
        $shop = $this->run('SELECT name FROM shop')->fetchColumn();

        return new Invoice($this->nextNumber(), $shop, $order);
    }

    private function nextNumber(): int
    {
        $this->run('UPDATE counters SET last_invoice = last_invoice + 1');

        return $this->run('SELECT last_invoice FROM counters')->fetchColumn();
    }

    private function run(string $sql, array $values = []): PDOStatement
    {
        $query = $this->db->prepare($sql);
        $query->execute($values);

        return $query;
    }
}
