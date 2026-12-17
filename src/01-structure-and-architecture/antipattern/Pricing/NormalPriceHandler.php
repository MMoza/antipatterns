<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Pricing;

class NormalPriceHandler extends BasePriceHandler
{
    protected function discount(): int
    {
        return $this->setting('discount.normal');
    }
}
