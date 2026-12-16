<?php

declare(strict_types=1);

namespace AntiPatterns\Concurrency;

/**
 * Warehouse - El almacen confirma las unidades que llegan. Tarda en responder.
 */
interface Warehouse
{
    public function confirm(int $productId, int $units): void;
}
