<?php

declare(strict_types=1);

namespace AntiPatterns\DataModeling\antipattern;

use PDO;

/**
 * ReturnManager - Primitive Obsession Antipattern
 *
 * Gestiona las devoluciones de una tienda usando solo tipos basicos:
 *
 * #17 Primitive Obsession
 * - IDs como int: un pedido y un producto se pueden intercambiar
 * - Fechas como string: cada pantalla las escribe en un formato
 * - Estados como int: hay que recordar que significa cada numero
 * - Dinero como float: los decimales no son exactos
 *
 * Como el tipo no garantiza nada, cada metodo tiene que validar por su cuenta.
 */
class ReturnManager
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // #17 Tres int seguidos - si cambias el orden, PHP no se queja
    public function requestReturn(
        int $orderId,
        int $productId,
        int $quantity,
        string $requestDate
    ): array {
        if ($quantity <= 0) {
            return ['error' => 'Cantidad no valida'];
        }

        $stmt = $this->db->prepare(
            'SELECT o.delivered_at, l.quantity
             FROM orders o
             JOIN order_lines l ON l.order_id = o.id
             WHERE o.id = :order AND l.product_id = :product'
        );
        $stmt->execute(['order' => $orderId, 'product' => $productId]);
        $line = $stmt->fetch();

        if (!$line) {
            return ['error' => 'El pedido no tiene ese producto'];
        }
        if ($quantity > $line['quantity']) {
            return ['error' => 'No se compraron tantas unidades'];
        }
        if (!$this->isWithinDeadline($line['delivered_at'], $requestDate)) {
            return ['error' => 'Fuera de plazo'];
        }

        $this->db->prepare(
            'INSERT INTO returns (order_id, product_id, quantity, status, requested_at)
             VALUES (:order, :product, :quantity, 1, :date)'
        )->execute([
            'order' => $orderId,
            'product' => $productId,
            'quantity' => $quantity,
            'date' => $requestDate,
        ]);

        return ['success' => true, 'return_id' => (int) $this->db->lastInsertId()];
    }

    // #17 Fechas como string - strtotime() adivina el formato
    // '04/05/2026' puede ser el 4 de mayo o el 5 de abril
    public function isWithinDeadline(string $deliveredAt, string $requestDate): bool
    {
        $seconds = strtotime($requestDate) - strtotime($deliveredAt);
        $days = (int) round($seconds / 86400);

        return $days <= 30;
    }

    // #17 Estado como int - acepta cualquier numero
    // 1 = solicitada, 2 = aprobada, 3 = reembolsada, 4 = rechazada
    public function changeStatus(int $returnId, int $status): void
    {
        $this->db->prepare('UPDATE returns SET status = :status WHERE id = :id')
            ->execute(['status' => $status, 'id' => $returnId]);
    }

    public function getStatusLabel(int $status): string
    {
        // Los mismos numeros, otra vez
        switch ($status) {
            case 1:
                return 'Solicitada';
            case 2:
                return 'Aprobada';
            case 3:
                return 'Reembolsada';
            case 4:
                return 'Rechazada';
            default:
                return 'Desconocido';
        }
    }

    // Y otra vez: aqui 1 y 2 significan "sin terminar"
    public function getOpenReturns(): array
    {
        return $this->db
            ->query('SELECT * FROM returns WHERE status = 1 OR status = 2 ORDER BY id')
            ->fetchAll();
    }

    // #17 Dinero como float - 39.99 + 19.99 no da exactamente 59.98
    public function refund(int $orderId, float $amount): array
    {
        if ($amount <= 0) {
            return ['error' => 'Importe no valido'];
        }

        $paid = $this->getPaidAmount($orderId);
        $refunded = $this->getRefundedAmount($orderId);

        if ($refunded + $amount > $paid) {
            return ['error' => 'El reembolso supera lo pagado'];
        }

        $this->saveRefund($orderId, $amount);

        return ['success' => true, 'refunded' => $refunded + $amount];
    }

    // Compensacion por las molestias, pensada para atencion al cliente
    // #17 Nadie comprueba el importe: un float puede ser negativo
    public function refundAsCourtesy(int $orderId, float $amount): array
    {
        $this->saveRefund($orderId, $amount);

        return ['success' => true, 'refunded' => $this->getRefundedAmount($orderId)];
    }

    public function getPaidAmount(int $orderId): float
    {
        $stmt = $this->db->prepare('SELECT total FROM orders WHERE id = :id');
        $stmt->execute(['id' => $orderId]);

        return (float) $stmt->fetchColumn();
    }

    public function getRefundedAmount(int $orderId): float
    {
        $stmt = $this->db->prepare('SELECT amount FROM refunds WHERE order_id = :id');
        $stmt->execute(['id' => $orderId]);

        $total = 0.0;
        foreach ($stmt->fetchAll() as $refund) {
            $total += (float) $refund['amount'];
        }

        return $total;
    }

    private function saveRefund(int $orderId, float $amount): void
    {
        $this->db->prepare('INSERT INTO refunds (order_id, amount) VALUES (:order, :amount)')
            ->execute(['order' => $orderId, 'amount' => $amount]);
    }
}
