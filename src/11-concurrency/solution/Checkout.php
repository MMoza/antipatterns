<?php

declare(strict_types=1);

namespace AntiPatterns\Concurrency\solution;

use AntiPatterns\Concurrency\Payments;
use AntiPatterns\Concurrency\Warehouse;
use PDO;
use Throwable;

/**
 * Checkout - Comprueba y cambia el dato en una sola instruccion.
 */
final class Checkout
{
    public function __construct(
        private readonly PDO $db,
        private readonly Payments $payments,
        private readonly Warehouse $warehouse,
    ) {}

    public function buy(string $customer, int $productId): bool
    {
        // Primero se aparta la unidad. Sin unidad no se cobra
        if (!$this->reserve($productId)) {
            return false;
        }

        try {
            $this->payments->charge($customer, $this->valueOf('SELECT price FROM products WHERE id = ?', $productId));
        } catch (Throwable $error) {
            // Si el pago falla, la unidad vuelve a estar a la venta
            $this->change('UPDATE products SET stock = stock + 1 WHERE id = ?', $productId);
            throw $error;
        }

        $this->change('INSERT INTO orders (customer, product_id) VALUES (?, ?)', $customer, $productId);

        return true;
    }

    /** La condicion va dentro del UPDATE: solo uno se lleva la ultima unidad. */
    private function reserve(int $productId): bool
    {
        return $this->change(
            'UPDATE products SET stock = stock - 1 WHERE id = ? AND stock >= 1',
            $productId,
        ) === 1;
    }

    /** Suma sobre el valor actual, no sobre uno leido antes. */
    public function addStock(int $productId, int $units): void
    {
        $this->warehouse->confirm($productId, $units);

        $this->change('UPDATE products SET stock = stock + ? WHERE id = ?', $units, $productId);
    }

    /** La tarjeta se marca antes de abonar. La segunda peticion no cambia nada. */
    public function redeemGiftCard(string $customer, int $cardId): bool
    {
        if ($this->change('UPDATE gift_cards SET used = 1 WHERE id = ? AND used = 0', $cardId) === 0) {
            return false;
        }

        try {
            $this->payments->credit($customer, $this->valueOf('SELECT amount FROM gift_cards WHERE id = ?', $cardId));
        } catch (Throwable $error) {
            $this->change('UPDATE gift_cards SET used = 0 WHERE id = ?', $cardId);
            throw $error;
        }

        return true;
    }

    /** Devuelve cuantas filas han cambiado. */
    private function change(string $sql, string|int ...$values): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($values);

        return $stmt->rowCount();
    }

    private function valueOf(string $sql, int $id): float
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);

        return (float) $stmt->fetchColumn();
    }
}
