<?php

declare(strict_types=1);

namespace AntiPatterns\DataModeling\solution;

use AntiPatterns\DataModeling\solution\ValueObjects\CalendarDate;
use AntiPatterns\DataModeling\solution\ValueObjects\Money;
use AntiPatterns\DataModeling\solution\ValueObjects\OrderId;
use AntiPatterns\DataModeling\solution\ValueObjects\ProductId;
use AntiPatterns\DataModeling\solution\ValueObjects\ReturnId;
use DomainException;
use PDO;

/**
 * ReturnService - Devoluciones con tipos propios.
 *
 * Los datos llegan ya validados por su tipo. Aqui solo quedan las reglas
 * del negocio: plazo, unidades compradas y limite del reembolso.
 */
final class ReturnService
{
    private const RETURN_DAYS = 30;

    public function __construct(
        private readonly PDO $db,
    ) {}

    public function requestReturn(
        OrderId $orderId,
        ProductId $productId,
        int $quantity,
        CalendarDate $requestDate,
    ): ReturnId {
        if ($quantity <= 0) {
            throw new DomainException('Cantidad no valida');
        }

        $stmt = $this->db->prepare(
            'SELECT o.delivered_at, l.quantity
             FROM orders o
             JOIN order_lines l ON l.order_id = o.id
             WHERE o.id = :order AND l.product_id = :product'
        );
        $stmt->execute(['order' => $orderId->value, 'product' => $productId->value]);
        $line = $stmt->fetch();

        if (!$line) {
            throw new DomainException('El pedido no tiene ese producto');
        }
        if ($quantity > $line['quantity']) {
            throw new DomainException('No se compraron tantas unidades');
        }

        $deliveredAt = CalendarDate::fromString($line['delivered_at']);
        if ($requestDate->daysSince($deliveredAt) > self::RETURN_DAYS) {
            throw new DomainException('Fuera de plazo');
        }

        $this->db->prepare(
            'INSERT INTO returns (order_id, product_id, quantity, status, requested_at)
             VALUES (:order, :product, :quantity, :status, :date)'
        )->execute([
            'order' => $orderId->value,
            'product' => $productId->value,
            'quantity' => $quantity,
            'status' => ReturnStatus::Requested->value,
            'date' => $requestDate->toString(),
        ]);

        return new ReturnId((int) $this->db->lastInsertId());
    }

    public function getStatus(ReturnId $returnId): ReturnStatus
    {
        $stmt = $this->db->prepare('SELECT status FROM returns WHERE id = :id');
        $stmt->execute(['id' => $returnId->value]);
        $status = $stmt->fetchColumn();

        if ($status === false) {
            throw new DomainException('La devolucion no existe');
        }

        return ReturnStatus::from((int) $status);
    }

    public function changeStatus(ReturnId $returnId, ReturnStatus $next): void
    {
        $current = $this->getStatus($returnId);

        if (!$current->canChangeTo($next)) {
            throw new DomainException("No se puede pasar de {$current->label()} a {$next->label()}");
        }

        $this->db->prepare('UPDATE returns SET status = :status WHERE id = :id')
            ->execute(['status' => $next->value, 'id' => $returnId->value]);
    }

    public function refund(OrderId $orderId, Money $amount): Money
    {
        $refunded = $this->getRefundedAmount($orderId)->add($amount);

        if ($refunded->isGreaterThan($this->getPaidAmount($orderId))) {
            throw new DomainException('El reembolso supera lo pagado');
        }

        $this->saveRefund($orderId, $amount);

        return $refunded;
    }

    public function refundAsCourtesy(OrderId $orderId, Money $amount): Money
    {
        $this->saveRefund($orderId, $amount);

        return $this->getRefundedAmount($orderId);
    }

    public function getRefundedAmount(OrderId $orderId): Money
    {
        $stmt = $this->db->prepare('SELECT amount FROM refunds WHERE order_id = :id');
        $stmt->execute(['id' => $orderId->value]);

        $total = Money::zero();
        foreach ($stmt->fetchAll() as $refund) {
            $total = $total->add(Money::fromAmount((float) $refund['amount']));
        }

        return $total;
    }

    private function getPaidAmount(OrderId $orderId): Money
    {
        $stmt = $this->db->prepare('SELECT total FROM orders WHERE id = :id');
        $stmt->execute(['id' => $orderId->value]);
        $total = $stmt->fetchColumn();

        if ($total === false) {
            throw new DomainException('El pedido no existe');
        }

        return Money::fromAmount((float) $total);
    }

    private function saveRefund(OrderId $orderId, Money $amount): void
    {
        $this->db->prepare('INSERT INTO refunds (order_id, amount) VALUES (:order, :amount)')
            ->execute(['order' => $orderId->value, 'amount' => $amount->amount()]);
    }
}
