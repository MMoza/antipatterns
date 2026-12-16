<?php

declare(strict_types=1);

namespace AntiPatterns\Naming\solution;

use PDO;

/**
 * OrderController - Recibe acciones de fuera, como las de una app.
 */
final class OrderController
{
    public function __construct(
        private readonly PDO $db,
        private readonly OrderService $orders,
    ) {}

    public function handle(string $name, array $data): array
    {
        $action = OrderAction::fromRequest($name);
        $id = $data['id'];
        $this->log($action, $id);

        if ($action === OrderAction::Show) {
            return $this->orders->show($id);
        }

        match ($action) {
            OrderAction::Ship => $this->orders->ship($id),
            OrderAction::Cancel => $this->orders->cancel($id),
            OrderAction::SendInvoice => $this->orders->sendInvoice($id),
            OrderAction::Delete => $this->orders->delete($id),
            OrderAction::AddNote => $this->orders->addNote($id, $data['text']),
            OrderAction::ApplyCoupon => $this->orders->applyCoupon($id, $data['percent']),
        };

        return [];
    }

    /** El registro guarda "delete" en lugar de "21". */
    private function log(OrderAction $action, int $orderId): void
    {
        $this->db
            ->prepare('INSERT INTO action_log (order_id, action) VALUES (:id, :action)')
            ->execute(['id' => $orderId, 'action' => $action->value]);
    }
}
