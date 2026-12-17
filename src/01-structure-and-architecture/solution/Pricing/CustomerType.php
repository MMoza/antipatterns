<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Pricing;

/**
 * Los tipos de cliente de la tienda. Al buscar CustomerType::Gold salen todos sus usos.
 */
enum CustomerType
{
    case Normal;
    case Gold;
}
