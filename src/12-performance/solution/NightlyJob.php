<?php

declare(strict_types=1);

namespace AntiPatterns\Performance\solution;

use PDO;
use Throwable;

/**
 * El mismo proceso de cada noche, por grupos pequenos.
 *
 * Solo hay un grupo en memoria, haya mil pedidos o un millon.
 */
class NightlyJob
{
    private const CHUNK_SIZE = 500;

    public function __construct(private PDO $db)
    {
    }

    /** Crea una factura por cada pedido pendiente. Devuelve cuantas ha creado. */
    public function createInvoices(): int
    {
        $created = 0;
        $lastId = 0;

        while ($orders = $this->pendingAfter($lastId)) {
            $this->invoiceChunk($orders);

            $created += count($orders);
            $lastId = end($orders)['id'];
        }

        return $created;
    }

    /** Cada linea del fichero: producto;precio. Devuelve cuantas ha leido. */
    public function importPrices(string $path): int
    {
        $update = $this->db->prepare('UPDATE products SET price = ? WHERE id = ?');
        $read = 0;

        foreach (PriceFile::read($path) as $productId => $price) {
            $update->execute([$price, $productId]);
            $read++;
        }

        return $read;
    }

    /** El siguiente grupo empieza despues del ultimo pedido visto. */
    private function pendingAfter(int $lastId): array
    {
        $query = $this->db->prepare(
            'SELECT id, customer, address, items, total
               FROM orders
              WHERE invoiced = 0
                AND id > :last_id
              ORDER BY id
              LIMIT :size'
        );
        $query->bindValue('last_id', $lastId, PDO::PARAM_INT);
        $query->bindValue('size', self::CHUNK_SIZE, PDO::PARAM_INT);
        $query->execute();

        return $query->fetchAll();
    }

    /** Un grupo se guarda entero o no se guarda. Los anteriores ya estan a salvo. */
    private function invoiceChunk(array $orders): void
    {
        $insert = $this->db->prepare('INSERT INTO invoices (order_id, content) VALUES (?, ?)');
        $update = $this->db->prepare('UPDATE orders SET invoiced = 1 WHERE id = ?');

        $this->db->beginTransaction();
        try {
            foreach ($orders as $order) {
                // Cada factura se guarda en cuanto se crea: no hay una lista con todas
                $insert->execute([$order['id'], $this->invoiceFor($order)]);
                $update->execute([$order['id']]);
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();

            throw $error;
        }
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
