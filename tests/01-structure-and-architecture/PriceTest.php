<?php

declare(strict_types=1);

namespace Tests\StructureAndArchitecture;

use AntiPatterns\StructureAndArchitecture\antipattern\Pricing\Events;
use AntiPatterns\StructureAndArchitecture\antipattern\Pricing\PriceFacade;
use AntiPatterns\StructureAndArchitecture\antipattern\Pricing\SummerSale;
use AntiPatterns\StructureAndArchitecture\solution\Pricing\CustomerType;
use AntiPatterns\StructureAndArchitecture\solution\Pricing\PriceCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Los mismos precios por el camino largo (#5) y por el corto.
 */
class PriceTest extends TestCase
{
    protected function setUp(): void
    {
        Events::reset();
    }

    protected function tearDown(): void
    {
        Events::reset();
    }

    #[DataProvider('prices')]
    public function testBothGiveTheSamePrice(string $type, bool $summerSale, float $expected): void
    {
        if ($summerSale) {
            SummerSale::register();
        }

        $customer = $type === 'gold' ? CustomerType::Gold : CustomerType::Normal;

        $this->assertSame($expected, (new PriceFacade())->price(100.0, $type));
        $this->assertSame($expected, (new PriceCalculator($summerSale))->price(100.0, $customer));
    }

    /** Lo que cuesta un producto de 100 euros. */
    public static function prices(): array
    {
        return [
            'normal' => ['normal', false, 100.0],
            'gold' => ['gold', false, 90.0],
            'normal, con la oferta' => ['normal', true, 95.0],
            'gold, con la oferta' => ['gold', true, 85.0],
        ];
    }

    /** El codigo que calcula el precio no nombra ni a la clase Gold ni a la oferta. */
    public function testTheSearchDoesNotFindWhoUsesThem(): void
    {
        $files = glob(__DIR__ . '/../../src/01-structure-and-architecture/antipattern/Pricing/*.php');
        $this->assertCount(8, $files, 'Siete para un cliente Gold, mas el de los clientes normales');

        foreach (['GoldPriceHandler', 'SummerSale'] as $class) {
            $mentions = array_filter($files, fn (string $file) => str_contains(file_get_contents($file), $class));
            $this->assertSame(["$class.php"], array_map(basename(...), array_values($mentions)));
        }
    }
}
