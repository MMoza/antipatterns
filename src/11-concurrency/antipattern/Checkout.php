<?php

declare(strict_types=1);

namespace AntiPatterns\Concurrency\antipattern;

use AntiPatterns\Concurrency\Payments;
use AntiPatterns\Concurrency\Warehouse;
use PDO;

/**
 * Checkout - Antipatron: Check-Then-Act Race Condition.
 *
 * Se mira un dato, pasa un rato y se actua como si no hubiera cambiado:
 *
 * - buy(): dos clientes ven la misma unidad y los dos la compran
 * - addStock(): guarda un calculo hecho con un numero antiguo
 * - redeemGiftCard(): la misma tarjeta se usa dos veces
 */
class Checkout
{
    private PDO $db;
    private Payments $payments;
    private Warehouse $warehouse;

    public function __construct(PDO $db, Payments $payments, Warehouse $warehouse)
    {
        $this->db = $db;
        $this->payments = $payments;
        $this->warehouse = $warehouse;
    }

    // #82 Comprobar, cobrar y restar son tres momentos distintos
    public function buy(string $customer, int $productId): bool
    {
        $product = $this->find('SELECT stock, price FROM products WHERE id = :id', $productId);

        // Comprobar: en este momento queda una unidad
        if ($product['stock'] < 1) {
            return false;
        }

        // Hueco: mientras se cobra, otro cliente hace la misma comprobacion
        $this->payments->charge($customer, $product['price']);

        // Actuar: resta sin volver a mirar si queda algo
        $this->db->prepare('UPDATE products SET stock = stock - 1 WHERE id = :id')
            ->execute(['id' => $productId]);
        $this->db->prepare('INSERT INTO orders (customer, product_id) VALUES (:customer, :id)')
            ->execute(['customer' => $customer, 'id' => $productId]);

        return true;
    }

    // #82 Si se vende algo mientras tanto, esa venta desaparece del stock
    public function addStock(int $productId, int $units): void
    {
        $product = $this->find('SELECT stock FROM products WHERE id = :id', $productId);

        $this->warehouse->confirm($productId, $units);

        $this->db->prepare('UPDATE products SET stock = :stock WHERE id = :id')
            ->execute(['stock' => $product['stock'] + $units, 'id' => $productId]);
    }

    // #82 Dos peticiones a la vez ven la tarjeta sin usar
    public function redeemGiftCard(string $customer, int $cardId): bool
    {
        $card = $this->find('SELECT amount, used FROM gift_cards WHERE id = :id', $cardId);

        if ($card['used'] === 1) {
            return false;
        }

        $this->payments->credit($customer, $card['amount']);

        $this->db->prepare('UPDATE gift_cards SET used = 1 WHERE id = :id')
            ->execute(['id' => $cardId]);

        return true;
    }

    private function find(string $sql, int $id): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }
}
