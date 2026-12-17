<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Catalog;

use RuntimeException;

/** El catalogo no responde, sea cual sea el motivo. */
final class CatalogUnavailable extends RuntimeException
{
}
