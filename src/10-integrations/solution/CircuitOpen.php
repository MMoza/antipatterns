<?php

declare(strict_types=1);

namespace AntiPatterns\Integrations\solution;

use RuntimeException;

/**
 * CircuitOpen - No se ha llamado al servicio porque sabemos que esta caido.
 */
final class CircuitOpen extends RuntimeException
{
}
