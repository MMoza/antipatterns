<?php

declare(strict_types=1);

namespace AntiPatterns\Communication\antipattern;

use PDO;

/**
 * OrderPage - Antipatron: Presentation Mixed with Domain.
 *
 * La pagina de un pedido consulta, calcula, guarda y escribe HTML a la vez:
 *
 * - show(): consultas y reglas del negocio entre las etiquetas
 * - show(): abrir la pagina regala puntos, tambien al recargar
 * - buildEmail(): copia los calculos y olvida una regla
 * - getTotalForApp(): saca el total leyendo el HTML
 */
class OrderPage
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // #35 Datos, reglas y etiquetas en el mismo metodo
    public function show(int $orderId): string
    {
        $stmt = $this->db->prepare('SELECT o.*, c.name FROM orders o JOIN customers c ON c.id = o.customer_id WHERE o.id = :id');
        $stmt->execute(['id' => $orderId]);
        $order = $stmt->fetch();

        $html = "<h1>Pedido {$order['id']}</h1>";
        $html .= '<p>Hola, ' . htmlspecialchars($order['name']) . '</p>';
        $html .= '<ul>';

        $total = 0.0;
        $lines = $this->db->prepare('SELECT * FROM order_lines WHERE order_id = :id');
        $lines->execute(['id' => $orderId]);

        foreach ($lines->fetchAll() as $line) {
            // Una consulta mas por cada producto, en mitad de la lista
            $stmt = $this->db->prepare('SELECT name, price FROM products WHERE id = :id');
            $stmt->execute(['id' => $line['product_id']]);
            $product = $stmt->fetch();

            $html .= '<li>' . $line['quantity'] . ' x ' . htmlspecialchars($product['name']);
            $amount = $product['price'] * $line['quantity'];

            // Regla: 10 % de descuento desde 3 unidades
            if ($line['quantity'] >= 3) {
                $amount = $amount * 0.9;
                $html .= ' <small>10 % de descuento</small>';
            }

            $total += $amount;
            $html .= '</li>';
        }
        $html .= '</ul>';

        // Regla: envio gratis desde 50 euros
        if ($total >= 50) {
            $html .= '<p>Envio gratis</p>';
        } else {
            $total += 4.95;
            $html .= '<p>Envio: 4,95 euros</p>';
        }

        // Abrir la pagina cambia los datos del cliente
        if ($order['status'] === 'paid') {
            $this->db->prepare('UPDATE customers SET points = points + 10 WHERE id = :id')
                ->execute(['id' => $order['customer_id']]);
            $html .= '<p>Has ganado 10 puntos</p>';
        }

        $html .= '<p class="total">' . number_format($total, 2, ',', '.') . ' euros</p>';

        return $html;
    }

    // #35 El calculo copiado de show(), sin la regla del envio gratis
    public function buildEmail(int $orderId): string
    {
        $stmt = $this->db->prepare(
            'SELECT l.quantity, p.name, p.price
             FROM order_lines l
             JOIN products p ON p.id = l.product_id
             WHERE l.order_id = :id'
        );
        $stmt->execute(['id' => $orderId]);

        $text = "Gracias por tu pedido $orderId\n";
        $total = 0.0;

        foreach ($stmt->fetchAll() as $line) {
            $amount = $line['price'] * $line['quantity'];
            if ($line['quantity'] >= 3) {
                $amount = $amount * 0.9;
            }
            $total += $amount;
            $text .= "{$line['quantity']} x {$line['name']}\n";
        }

        $total += 4.95;

        return $text . 'Total: ' . number_format($total, 2, ',', '.') . ' euros';
    }

    // #35 El total solo existe dentro del HTML, asi que se busca ahi
    public function getTotalForApp(int $orderId): float
    {
        $html = $this->show($orderId);
        preg_match('/class="total">([\d.,]+)/', $html, $matches);

        return (float) str_replace(',', '.', $matches[1]);
    }
}
