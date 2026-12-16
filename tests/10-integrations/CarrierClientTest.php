<?php

declare(strict_types=1);

namespace Tests\Integrations;

use AntiPatterns\Integrations\antipattern\CarrierClient;
use AntiPatterns\Integrations\CarrierError;
use AntiPatterns\Integrations\CarrierSimulator;
use AntiPatterns\Integrations\SimulatedClock;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * Tests que demuestran los problemas de reintentar sin control (#78).
 */
class CarrierClientTest extends TestCase
{
    private const FOREVER = PHP_INT_MAX;

    public function testWorksWhenTheCarrierAnswers(): void
    {
        $carrier = $this->carrier();
        $client = new CarrierClient($carrier);

        $this->assertSame(4.95, $client->price('28001'));
        $this->assertSame('ETIQUETA-7', $client->shipOrder(7));
        $this->assertSame(2, $carrier->calls());
    }

    /** 30 segundos de caida, con respuestas de 10 ms. */
    public function testAShortOutageGets3000Calls(): void
    {
        $carrier = $this->carrier(downUntil: 30_000);

        (new CarrierClient($carrier))->price('28001');

        $this->assertSame(3000, $carrier->calls());
    }

    public function testNeverStopsIfTheCarrierDoesNotComeBack(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Simulacion parada tras 10000 llamadas');

        (new CarrierClient($this->carrier(self::FOREVER)))->price('28001');
    }

    /** El servicio funciona, pero el codigo postal esta mal. */
    public function testRetriesAnErrorThatCannotBeFixed(): void
    {
        $this->expectException(LogicException::class);

        (new CarrierClient($this->carrier()))->price('2800');
    }

    /** 3 x 3 x 3. */
    public function testOneOrderMakes27Calls(): void
    {
        $carrier = $this->carrier(self::FOREVER);

        try {
            (new CarrierClient($carrier))->shipOrder(1);
            $this->fail('El servicio esta caido');
        } catch (CarrierError) {
            $this->assertSame(27, $carrier->calls());
        }
    }

    public function testTwentyOrdersMake540Calls(): void
    {
        $carrier = $this->carrier(self::FOREVER);

        $labels = (new CarrierClient($carrier))->shipAll(range(1, 20));

        $this->assertSame([], array_filter($labels));
        $this->assertSame(540, $carrier->calls());
    }

    private function carrier(int $downUntil = 0): CarrierSimulator
    {
        return new CarrierSimulator(new SimulatedClock(), $downUntil);
    }
}
