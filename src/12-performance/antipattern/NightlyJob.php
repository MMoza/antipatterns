<?php

declare(strict_types=1);

namespace AntiPatterns\Performance\antipattern;

use PDO;

/**
 * Antipatron #87 - Batch Processing via Memory Explosion.
 *
 * El proceso de cada noche: crea las facturas pendientes y actualiza los precios.
 * Lo carga todo en memoria antes de empezar.
 */
class NightlyJob
{
    public function __construct(private PDO $db)
    {
    }

    /** Crea una factura por cada pedido pendiente. Devuelve cuantas ha creado. */
    public function createInvoices(): int
    {
        // #87: todos los pedidos pendientes, sean los que sean
        $orders = $this->db
            ->query('SELECT * FROM orders WHERE invoiced = 0')
            ->fetchAll();

        // Y ademas, todas las facturas a la vez
        $invoices = [];
        foreach ($orders as $order) {
            $invoices[$order['id']] = $this->invoiceFor($order);
        }

        // Hasta aqui no se ha guardado ninguna
        $insert = $this->db->prepare('INSERT INTO invoices (order_id, content) VALUES (?, ?)');
        $update = $this->db->prepare('UPDATE orders SET invoiced = 1 WHERE id = ?');

        $this->db->beginTransaction();
        foreach ($invoices as $orderId => $content) {
            $insert->execute([$orderId, $content]);
            $update->execute([$orderId]);
        }
        $this->db->commit();

        return count($invoices);
    }

    /** Cada linea del fichero: producto;precio. Devuelve cuantas ha leido. */
    public function importPrices(string $path): int
    {
        // #87: el fichero entero, linea a linea, en un array
        $lines = file($path, FILE_IGNORE_NEW_LINES);

        $update = $this->db->prepare('UPDATE products SET price = ? WHERE id = ?');
        foreach ($lines as $line) {
            [$productId, $price] = explode(';', $line);
            $update->execute([(float) $price, (int) $productId]);
        }

        return count($lines);
    }

    private function invoiceFor(array $order): string
    {
        return implode("\n", [
            "Factura del pedido {$order['id']}",
            "Cliente: {$order['customer']}",
            "Direccion: {$order['address']}",
            $order['items'],
            'Total: ' . number_format($order['total'], 2, ',', '.') . ' euros',
        ]);
    }
}
