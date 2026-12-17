<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern;

use AntiPatterns\StructureAndArchitecture\Outbox;
use DateTimeImmutable;
use PDO;

/**
 * Antipatron #2 - God Method.
 *
 * Un solo metodo busca, decide, calcula, guarda y avisa al cliente.
 */
class ReturnDesk
{
    public function __construct(private PDO $db, private Outbox $outbox)
    {
    }

    public function process(int $orderId, bool $damaged, string $today): string
    {
        // Buscar el pedido
        $query = $this->db->prepare('SELECT * FROM orders WHERE id = ?');
        $query->execute([$orderId]);
        $order = $query->fetch();

        if ($order) {
            // Precio de los productos
            $amount = $order['price'] * $order['quantity'];

            if ($damaged) {
                // Con danos se devuelve un 20 % menos
                $amount = $amount * 0.8;
            } else {
                // #2: el producto vuelve al almacen antes de saber si se acepta
                $stock = $this->db->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
                $stock->execute([$order['quantity'], $order['product_id']]);
            }

            // Texto del correo
            $message = "Te devolvemos $amount euros";

            // Plazo de 30 dias
            $days = (new DateTimeImmutable($order['delivered_at']))->diff(new DateTimeImmutable($today))->days;

            if ($days <= 30) {
                if ($order['status'] !== 'returned') {
                    if ($order['home_pickup']) {
                        // La recogida en casa cuesta 6 euros en las devoluciones pequenas
                        if ($amount < 100) {
                            // #2: el correo ya esta escrito con la cantidad de antes
                            $amount = $amount - 6;
                        }
                    }

                    // Guardar la devolucion
                    $refund = $this->db->prepare('INSERT INTO refunds (order_id, amount) VALUES (?, ?)');
                    $refund->execute([$orderId, $amount]);

                    // Marcar el pedido
                    $update = $this->db->prepare("UPDATE orders SET status = 'returned' WHERE id = ?");
                    $update->execute([$orderId]);
                } else {
                    $message = 'Este pedido ya se devolvio';
                }
            } else {
                $message = 'El plazo de 30 dias ha terminado';
            }

            // Avisar al cliente
            $this->outbox->send($message);
        } else {
            $message = 'No existe ese pedido';
        }

        return $message;
    }
}
