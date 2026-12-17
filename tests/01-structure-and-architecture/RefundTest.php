<?php

declare(strict_types=1);

namespace Tests\StructureAndArchitecture;

use AntiPatterns\StructureAndArchitecture\solution\Returns\Refund;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * El calculo, solo. Sin base de datos, sin pedidos guardados y sin correos.
 */
class RefundTest extends TestCase
{
    #[DataProvider('returns')]
    public function testTheTotal(float $price, bool $damaged, bool $pickup, float $expected): void
    {
        $order = ['price' => $price, 'quantity' => 2, 'home_pickup' => $pickup];

        $this->assertSame($expected, Refund::forOrder($order, $damaged)->total());
    }

    public static function returns(): array
    {
        return [
            'en la tienda' => [45.0, false, false, 90.0],
            'recogida en casa' => [45.0, false, true, 84.0],
            'con danos' => [45.0, true, false, 72.0],
            'con danos y recogida' => [45.0, true, true, 66.0],
            'recogida gratis desde 100 euros' => [50.0, false, true, 100.0],
        ];
    }

    public function testEachAmountHasItsName(): void
    {
        $refund = Refund::forOrder(['price' => 45.0, 'quantity' => 2, 'home_pickup' => true], damaged: true);

        $this->assertSame([90.0, 18.0, 6.0], [$refund->products, $refund->damage, $refund->pickup]);
    }
}
