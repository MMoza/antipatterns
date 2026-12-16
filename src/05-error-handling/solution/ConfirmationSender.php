<?php

declare(strict_types=1);

namespace AntiPatterns\ErrorHandling\solution;

use AntiPatterns\ErrorHandling\Contracts\Logger;
use AntiPatterns\ErrorHandling\Contracts\Mailer;
use AntiPatterns\ErrorHandling\Contracts\MailerUnavailable;
use PDO;

/**
 * ConfirmationSender - Correo de confirmacion.
 */
final class ConfirmationSender
{
    public function __construct(
        private readonly PDO $db,
        private readonly Mailer $mailer,
        private readonly Logger $logger,
    ) {}

    /** El pedido ya esta pagado: un correo no debe pararlo, pero tampoco perderse. */
    public function send(string $email, float $total): void
    {
        $text = "Pedido confirmado: $total euros";

        try {
            $this->mailer->send($email, $text);
        } catch (MailerUnavailable $error) {
            $this->logger->error('Correo de confirmacion pendiente', $error);
            $this->saveForLater($email, $text);
        }
    }

    private function saveForLater(string $email, string $text): void
    {
        $this->db->prepare('INSERT INTO pending_emails (email, text) VALUES (:email, :text)')
            ->execute(['email' => $email, 'text' => $text]);
    }
}
