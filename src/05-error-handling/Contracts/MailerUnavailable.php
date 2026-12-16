<?php

declare(strict_types=1);

namespace AntiPatterns\ErrorHandling\Contracts;

use RuntimeException;

final class MailerUnavailable extends RuntimeException
{
}
