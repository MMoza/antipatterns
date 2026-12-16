<?php

declare(strict_types=1);

namespace Tests\Team;

use AntiPatterns\Team\antipattern\LegacyShipping;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Una foto de lo que la clase antigua hace hoy, con sus errores.
 * No dice que este bien: avisa si algo cambia sin querer.
 */
class LegacyShippingTest extends TestCase
{
    #[DataProvider('whatItDoesToday')]
    public function testItStillDoesTheSame(int $kilos, string $zone, float $today): void
    {
        $this->assertSame($today, (new LegacyShipping())->calc($kilos, $zone));
    }

    public static function whatItDoesToday(): array
    {
        return [
            'ligero, peninsula' => [5, 'mainland', 4.0],
            'en el limite, peninsula' => [10, 'mainland', 4.0],
            'pesado, peninsula' => [12, 'mainland', 6.0],
            'ligero, islas' => [5, 'islands', 9.0],
            'en el limite, islas' => [10, 'islands', 9.0],
            // Estos dos estan mal, y aun asi se apuntan
            'pesado, islas' => [12, 'islands', 13.0],
            'muy pesado, islas' => [15, 'islands', 19.0],
        ];
    }
}
