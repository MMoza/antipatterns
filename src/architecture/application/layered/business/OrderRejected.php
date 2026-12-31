<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\application\layered\business;

use DomainException;

/**
 * Un pedido que incumple las reglas del negocio.
 */
final class OrderRejected extends DomainException
{
}
