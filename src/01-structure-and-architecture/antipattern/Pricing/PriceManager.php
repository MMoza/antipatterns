<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Pricing;

/**
 * Elige quien calcula el precio.
 */
class PriceManager
{
    public function process(array $data): float
    {
        // #5: el nombre de la clase se construye con trozos. El buscador no encuentra este uso
        $handler = __NAMESPACE__ . '\\' . ucfirst($data['type']) . 'PriceHandler';

        return (new $handler())->handle($data['base']);
    }
}
