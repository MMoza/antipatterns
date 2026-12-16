<?php

declare(strict_types=1);

namespace AntiPatterns\Observability\solution;

/**
 * Importancia de cada linea, de menos a mas.
 */
enum Level: int
{
    case Debug = 100;
    case Info = 200;
    case Error = 400;
}
