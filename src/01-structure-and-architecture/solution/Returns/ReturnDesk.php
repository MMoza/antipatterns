<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Returns;

use AntiPatterns\StructureAndArchitecture\Outbox;
use DateTimeImmutable;
use PDO;

/**
 * Devoluciones de la tienda. process() cuenta los pasos; cada paso tiene su metodo.
 */
class ReturnDesk
{
    private const DAYS_TO_RETURN = 30;

    public function __construct(private PDO $db, private Outbox $outbox)
    {
    }

    public function process(int $orderId, bool $damaged, string $today): string
    {
        $order = $this->find($orderId);

        if ($order === null) {
            return 'No existe ese pedido';
        }

        $rejection = $this->rejectionReason($order, $today);

        if ($rejection !== null) {
            return $this->notify($rejection);
        }

        $refund = Refund::forOrder($order, $damaged);
        $this->save($order, $refund, $damaged);

        return $this->notify("Te devolvemos {$refund->total()} euros");
    }

    private function find(int $orderId): ?array
    {
        $query = $this->db->prepare('SELECT * FROM orders WHERE id = ?');
        $query->execute([$orderId]);

        return $query->fetch() ?: null;
    }

    /** Solo decide. No guarda nada, asi que un rechazo no deja nada a medias. */
    private function rejectionReason(array $order, string $today): ?string
    {
        $days = (new DateTimeImmutable($order['delivered_at']))->diff(new DateTimeImmutable($today))->days;

        if ($days > self::DAYS_TO_RETURN) {
            return 'El plazo de 30 dias ha terminado';
        }

        if ($order['status'] === 'returned') {
            return 'Este pedido ya se devolvio';
        }

        return null;
    }

    /** Todos los cambios juntos: o se guardan todos o ninguno. */
    private function save(array $order, Refund $refund, bool $damaged): void
    {
        $this->db->beginTransaction();

        try {
            if (!$damaged) {
                $this->run('UPDATE products SET stock = stock + ? WHERE id = ?', [
                    $order['quantity'],
                    $order['product_id'],
                ]);
            }

            $this->run('INSERT INTO refunds (order_id, amount) VALUES (?, ?)', [$order['id'], $refund->total()]);
            $this->run("UPDATE orders SET status = 'returned' WHERE id = ?", [$order['id']]);
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();

            throw $error;
        }
    }

    private function run(string $sql, array $values): void
    {
        $this->db->prepare($sql)->execute($values);
    }

    private function notify(string $message): string
    {
        $this->outbox->send($message);

        return $message;
    }
}
