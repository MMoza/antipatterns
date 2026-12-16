<?php

declare(strict_types=1);

namespace Tests\Maintainability;

use AntiPatterns\Maintainability\antipattern\OrderDesk;
use AntiPatterns\Maintainability\antipattern\ShipmentService;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Tests que demuestran los problemas de tener demasiados parametros (#34).
 * Todos pasan: las llamadas equivocadas tambien funcionan.
 */
class LongParameterListTest extends TestCase
{
    /** Ana vive en Palma: el envio a las islas cuesta 9.95. */
    private const ORDER = [
        'id' => 7,
        'name' => 'Ana',
        'street' => 'Calle del Mar 3',
        'postal_code' => '07001',
        'city' => 'Palma',
        'weight' => 1.2,
        'width' => 20.0,
        'height' => 10.0,
        'length' => 30.0,
    ];

    private OrderDesk $desk;

    protected function setUp(): void
    {
        $this->desk = new OrderDesk(new ShipmentService());
    }

    public function testShipsAnOrder(): void
    {
        $this->assertSame([
            'order_id' => 7,
            'price' => 9.95,
            'label' => "De: Tienda Atlas, Calle Mayor 1, 28013 Madrid\nPara: Ana, Calle del Mar 3, 07001 Palma",
        ], $this->desk->shipOrder(self::ORDER));
    }

    public function testABigLightParcelCostsMore(): void
    {
        $result = $this->desk->shipOrder(['width' => 40.0, 'height' => 40.0] + self::ORDER);

        $this->assertSame(13.95, $result['price']);
    }

    public function testNeedsEighteenParameters(): void
    {
        $method = new ReflectionMethod(ShipmentService::class, 'createShipment');

        $this->assertSame(18, $method->getNumberOfParameters());
    }

    /** Se cobra 4.95 en lugar de 9.95 y la etiqueta sale mal. */
    public function testSwappedTextsGoUnnoticed(): void
    {
        $result = $this->desk->shipReplacement(self::ORDER);

        $this->assertSame(4.95, $result['price']);
        $this->assertStringContainsString('Para: Ana, Calle del Mar 3, Palma 07001', $result['label']);
    }

    /** Se cobra un seguro de 2.50 y el regalo llega sin envolver. */
    public function testTheGiftIsInsuredInsteadOfWrapped(): void
    {
        $result = $this->desk->shipGift(self::ORDER);

        $this->assertSame(12.45, $result['price']);
        $this->assertStringContainsString('Asegurado', $result['label']);
        $this->assertStringNotContainsString('Envolver', $result['label']);
    }

    public function testShipsWithANote(): void
    {
        $result = $this->desk->shipWithNote(self::ORDER, 'Dejar en porteria');

        $this->assertSame(9.95, $result['price']);
        $this->assertStringEndsWith('Nota: Dejar en porteria', $result['label']);
    }
}
