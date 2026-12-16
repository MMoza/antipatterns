<?php

declare(strict_types=1);

namespace AntiPatterns\Communication\solution;

/**
 * OrderEmailView - El mismo pedido, como texto para un correo.
 */
final class OrderEmailView
{
    public function render(Order $order): string
    {
        $text = "Gracias por tu pedido {$order->id}\n";
        foreach ($order->lines as $line) {
            $text .= "{$line->quantity} x {$line->product}\n";
        }

        return $text . 'Total: ' . number_format($order->total(), 2, ',', '.') . ' euros';
    }
}
