<?php

declare(strict_types=1);

namespace AntiPatterns\Deployment;

/** Guarda los correos en lugar de enviarlos. */
class Mailer
{
    /** @var list<string> */
    private array $sent = [];

    /** Antes se llamaba sendConfirmation() y solo recibia el correo. */
    public function confirmOrder(string $email, int $orderId): void
    {
        $this->sent[] = "$email: pedido $orderId confirmado";
    }

    /** @return list<string> */
    public function sent(): array
    {
        return $this->sent;
    }
}
