<?php

declare(strict_types=1);

namespace AntiPatterns\Team\antipattern;

/**
 * NO TOCAR. Lleva anos funcionando y nadie sabe como.
 */
class LegacyShipping
{
    public function calc(int $k, string $z): float
    {
        $t = 4.0;

        if ($z === 'islands') {
            $t = 9.0;

            if ($k > 10) {
                $t += $k - 10;
            }
        }

        // #101: las islas ya han pagado estos kilos. Todos lo saben, nadie lo arregla
        if ($k > 10) {
            $t += $k - 10;
        }

        return $t;
    }
}
