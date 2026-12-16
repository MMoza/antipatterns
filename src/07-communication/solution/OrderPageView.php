<?php

declare(strict_types=1);

namespace AntiPatterns\Communication\solution;

/**
 * OrderPageView - Convierte un pedido en HTML. No calcula ni consulta nada.
 */
final class OrderPageView
{
    public function render(Order $order): string
    {
        $lines = implode('', array_map($this->renderLine(...), $order->lines));
        $customer = htmlspecialchars($order->customer);
        $shipping = $order->shippingCost() === 0.0
            ? 'Envio gratis'
            : 'Envio: ' . $this->format($order->shippingCost());

        return <<<HTML
            <h1>Pedido {$order->id}</h1>
            <p>Hola, {$customer}</p>
            <ul>{$lines}</ul>
            <p>{$shipping}</p>
            <p class="total">{$this->format($order->total())}</p>
            HTML;
    }

    private function renderLine(OrderLine $line): string
    {
        $note = $line->hasDiscount() ? ' <small>10 % de descuento</small>' : '';

        return "<li>{$line->quantity} x " . htmlspecialchars($line->product) . "$note</li>";
    }

    private function format(float $amount): string
    {
        return number_format($amount, 2, ',', '.') . ' euros';
    }
}
