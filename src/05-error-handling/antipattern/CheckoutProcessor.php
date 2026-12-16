<?php

declare(strict_types=1);

namespace AntiPatterns\ErrorHandling\antipattern;

use AntiPatterns\ErrorHandling\Contracts\Mailer;
use AntiPatterns\ErrorHandling\Contracts\PaymentGateway;
use Exception;
use PDO;
use Throwable;

/**
 * CheckoutProcessor - Antipatron: Silent Catch.
 *
 * Cada paso captura sus errores y no avisa a nadie. El pedido siempre
 * termina "bien", aunque algo haya fallado por el camino:
 *
 * - getDiscount(): un cupon caducado se convierte en un descuento de 0
 * - getShippingCost(): un fallo del codigo se convierte en envio gratis
 * - reserveStock(): se vende un producto agotado
 * - charge(): el pedido queda pagado sin haber cobrado
 * - sendConfirmation(): el correo se pierde y nadie lo sabe
 */
class CheckoutProcessor
{
    private PDO $db;
    private PaymentGateway $payments;
    private Mailer $mailer;

    public function __construct(PDO $db, PaymentGateway $payments, Mailer $mailer)
    {
        $this->db = $db;
        $this->payments = $payments;
        $this->mailer = $mailer;
    }

    // #27 Pase lo que pase, la respuesta es la misma
    public function checkout(int $orderId, ?string $couponCode, string $today): array
    {
        $order = $this->getOrder($orderId);

        $discount = $this->getDiscount($couponCode, $order['total'], $today);
        $shipping = $this->getShippingCost($order['postal_code']);
        $total = round($order['total'] - $discount + $shipping, 2);

        $this->reserveStock($order['product_id'], $order['quantity']);
        $this->charge($orderId, $total);
        $this->sendConfirmation($order['email'], $total);

        return ['success' => true, 'total' => $total];
    }

    // #27 Devuelve 0: parece un resultado normal, no un error
    public function getDiscount(?string $couponCode, float $total, string $today): float
    {
        if ($couponCode === null) {
            return 0.0;
        }

        try {
            $stmt = $this->db->prepare('SELECT percent, expires_at FROM coupons WHERE code = :code');
            $stmt->execute(['code' => $couponCode]);
            $coupon = $stmt->fetch();

            if (!$coupon || $coupon['expires_at'] < $today) {
                throw new Exception('Cupon no valido');
            }

            return round($total * $coupon['percent'] / 100, 2);
        } catch (Exception $e) {
            return 0.0; // Parece un descuento normal
        }
    }

    // #27 Throwable lo captura todo, tambien los fallos del propio codigo
    public function getShippingCost(?string $postalCode): float
    {
        try {
            // Sin codigo postal, str_starts_with() recibe null y da un TypeError
            $isIsland = str_starts_with($postalCode, '07') || str_starts_with($postalCode, '35');

            return $isIsland ? 9.95 : 4.95;
        } catch (Throwable $e) {
            return 0.0;
        }
    }

    // #27 El error se lanza y se pierde en el mismo metodo
    private function reserveStock(int $productId, int $quantity): void
    {
        try {
            $stmt = $this->db->prepare(
                'UPDATE products SET stock = stock - :quantity WHERE id = :id AND stock >= :quantity'
            );
            $stmt->execute(['quantity' => $quantity, 'id' => $productId]);

            if ($stmt->rowCount() === 0) {
                throw new Exception('No queda stock');
            }
        } catch (Exception $e) {
            // No deberia pasar
        }
    }

    // #27 Si el cobro falla, el pedido se marca como pagado igualmente
    private function charge(int $orderId, float $total): void
    {
        try {
            $this->payments->charge($orderId, $total);
        } catch (Exception $e) {
            // TODO: revisar
        }

        $this->db->prepare("UPDATE orders SET status = 'paid' WHERE id = :id")
            ->execute(['id' => $orderId]);
    }

    // #27 Seguir adelante es correcto, pero nadie sabra que falta un correo
    private function sendConfirmation(string $email, float $total): void
    {
        try {
            $this->mailer->send($email, "Pedido confirmado: $total euros");
        } catch (Exception $e) {
        }
    }

    private function getOrder(int $orderId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id');
        $stmt->execute(['id' => $orderId]);

        return $stmt->fetch();
    }
}
