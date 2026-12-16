<?php

declare(strict_types=1);

namespace Tests\ErrorHandling;

use AntiPatterns\ErrorHandling\Contracts\Logger;
use AntiPatterns\ErrorHandling\Contracts\Mailer;
use AntiPatterns\ErrorHandling\Contracts\MailerUnavailable;
use AntiPatterns\ErrorHandling\Contracts\PaymentGateway;
use AntiPatterns\ErrorHandling\Contracts\PaymentRejected;
use Throwable;

/**
 * Doubles - Banco, correo y registro de mentira, en un solo objeto.
 */
final class Doubles implements PaymentGateway, Mailer, Logger
{
    public bool $bankRejects = false;
    public bool $mailFails = false;
    /** @var float[] */
    public array $charges = [];
    /** @var string[] */
    public array $emails = [];
    /** @var Throwable[] */
    public array $errors = [];

    public function charge(int $orderId, float $amount): void
    {
        if ($this->bankRejects) {
            throw new PaymentRejected('Tarjeta rechazada');
        }
        $this->charges[] = $amount;
    }

    public function send(string $to, string $text): void
    {
        if ($this->mailFails) {
            throw new MailerUnavailable('El servidor de correo no responde');
        }
        $this->emails[] = $text;
    }

    public function error(string $message, Throwable $error): void
    {
        $this->errors[] = $error;
    }
}
