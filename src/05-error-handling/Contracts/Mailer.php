<?php

declare(strict_types=1);

namespace AntiPatterns\ErrorHandling\Contracts;

interface Mailer
{
    /** @throws MailerUnavailable si el correo no se puede enviar */
    public function send(string $to, string $text): void;
}
