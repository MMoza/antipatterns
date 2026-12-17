<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Pricing;

class GoldPriceHandler extends BasePriceHandler
{
    protected function discount(): int
    {
        // #5: cuanto es? Hay que subir a la clase madre, y de ahi ir a Settings
        return $this->setting('discount.gold');
    }
}
