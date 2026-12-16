<?php

declare(strict_types=1);

namespace Tests\Maintainability;

use AntiPatterns\Maintainability\solution\Address;
use AntiPatterns\Maintainability\solution\OrderDesk;
use AntiPatterns\Maintainability\solution\Parcel;
use AntiPatterns\Maintainability\solution\Shipment;
use AntiPatterns\Maintainability\solution\ShipmentService;
use AntiPatterns\Maintainability\solution\ShippingOptions;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Los mismos envios que en LongParameterListTest, con datos agrupados.
 */
class ShipmentTest extends TestCase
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
        $store = new Address('Tienda Atlas', 'Calle Mayor 1', '28013', 'Madrid');
        $this->desk = new OrderDesk(new ShipmentService(), $store);
    }

    public function testShipsAnOrder(): void
    {
        $expected = [
            'order_id' => 7,
            'price' => 9.95,
            'label' => "De: Tienda Atlas, Calle Mayor 1, 28013 Madrid\nPara: Ana, Calle del Mar 3, 07001 Palma",
        ];

        $this->assertSame($expected, $this->desk->shipOrder(self::ORDER));
        $this->assertSame($expected, $this->desk->shipReplacement(self::ORDER));
    }

    public function testABigLightParcelCostsMore(): void
    {
        $result = $this->desk->shipOrder(['width' => 40.0, 'height' => 40.0] + self::ORDER);

        $this->assertSame(13.95, $result['price']);
    }

    public function testNeedsASingleParameter(): void
    {
        foreach (['createShipment', 'calculatePrice', 'buildLabel'] as $name) {
            $this->assertSame(1, (new ReflectionMethod(ShipmentService::class, $name))->getNumberOfParameters());
        }
    }

    public function testACityIsNotAPostalCode(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Address('Ana', 'Calle del Mar 3', 'Palma', '07001');
    }

    public function testWrapsTheGift(): void
    {
        $result = $this->desk->shipGift(self::ORDER);

        $this->assertSame(11.45, $result['price']);
        $this->assertStringEndsWith('Envolver para regalo', $result['label']);
    }

    public function testShipsWithANote(): void
    {
        $result = $this->desk->shipWithNote(self::ORDER, 'Dejar en porteria');

        $this->assertStringEndsWith("Palma\nNota: Dejar en porteria", $result['label']);
    }

    public function testAllTheOptions(): void
    {
        $address = new Address('Luis', 'Calle Sol 2', '41001', 'Sevilla');
        $options = new ShippingOptions(express: true, insured: true, giftWrap: true, pickupDate: '2026-10-01');
        $shipment = new Shipment(1, $address, $address, new Parcel(6.0, 10.0, 10.0, 10.0), $options);

        $result = (new ShipmentService())->createShipment($shipment);

        $this->assertSame(15.95, $result['price']);
        $this->assertStringEndsWith("Urgente\nAsegurado\nEnvolver para regalo\nRecogida: 2026-10-01", $result['label']);
    }
}
