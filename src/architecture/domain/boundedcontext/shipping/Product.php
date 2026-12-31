<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\domain\boundedcontext\shipping;

/**
 * Un producto para envios: lo que viaja. Aqui no importa cuanto cuesta.
 */
final readonly class Product
{
    public function __construct(public int $id, public int $grams, public bool $fragile)
    {
    }
}
