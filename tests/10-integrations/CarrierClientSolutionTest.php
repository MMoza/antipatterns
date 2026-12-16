<?php

declare(strict_types=1);

namespace Tests\Integrations;

use AntiPatterns\Integrations\CarrierError;
use AntiPatterns\Integrations\CarrierSimulator;
use AntiPatterns\Integrations\SimulatedClock;
use AntiPatterns\Integrations\solution\CarrierClient;
use AntiPatterns\Integrations\solution\CircuitBreaker;
use AntiPatterns\Integrations\solution\CircuitOpen;
use AntiPatterns\Integrations\solution\Retry;
use PHPUnit\Framework\TestCase;

/**
 * Tests de la solucion: pocos intentos, con pausas y un corte si todo falla.
 */
class CarrierClientSolutionTest extends TestCase
{
    private const FOREVER = PHP_INT_MAX;

    private SimulatedClock $clock;
    private CarrierSimulator $carrier;

    public function testRecoversFromAShortFailure(): void
    {
        $client = $this->client(downUntil: 300);

        $this->assertSame(4.95, $client->price('28001'));
        $this->assertLessThanOrEqual(3, $this->carrier->calls());
    }

    public function testGivesUpAfterFourAttempts(): void
    {
        $client = $this->client(self::FOREVER);

        try {
            $client->price('28001');
            $this->fail('El servicio esta caido');
        } catch (CarrierError $error) {
            $this->assertTrue($error->temporary);
            $this->assertSame(4, $this->carrier->calls());
        }
    }

    /** Cada pausa esta entre la mitad y el total de 200, 400 y 800 ms. */
    public function testWaitsLongerEachTime(): void
    {
        $client = $this->client(self::FOREVER);

        try {
            $client->price('28001');
        } catch (CarrierError) {
            // Solo interesan las pausas
        }

        $this->assertCount(3, $this->clock->waits());
        foreach ([200, 400, 800] as $index => $longest) {
            $this->assertGreaterThanOrEqual($longest / 2, $this->clock->waits()[$index]);
            $this->assertLessThanOrEqual($longest, $this->clock->waits()[$index]);
        }
    }

    public function testDoesNotRepeatARejectedRequest(): void
    {
        $client = $this->client();

        try {
            $client->price('2800');
            $this->fail('El codigo postal esta mal');
        } catch (CarrierError $error) {
            $this->assertSame('El codigo postal "2800" no existe', $error->getMessage());
            $this->assertSame(1, $this->carrier->calls());
        }
    }

    public function testStopsCallingAfterFiveFailures(): void
    {
        $result = $this->client(self::FOREVER)->shipAll(range(1, 20));

        $this->assertSame(range(1, 20), $result['pending']);
        $this->assertSame(5, $this->carrier->calls());
    }

    /** Pasados 30 segundos prueba una vez y, si funciona, sigue. */
    public function testPendingOrdersGoOutWhenTheCarrierIsBack(): void
    {
        $client = $this->client(downUntil: 20_000);
        $pending = $client->shipAll(range(1, 20))['pending'];
        $this->clock->advance(30_000);

        $result = $client->shipAll($pending);

        $this->assertCount(20, $result['labels']);
        $this->assertSame([], $result['pending']);
    }

    public function testOpensAgainIfTheTestCallFails(): void
    {
        $client = $this->client(self::FOREVER);
        $client->shipAll([1, 2]);
        $this->clock->advance(30_000);

        $this->assertSame([3, 4], $client->shipAll([3, 4])['pending']);
        $this->assertSame(6, $this->carrier->calls());

        $this->expectException(CircuitOpen::class);
        $client->price('28001');
    }

    /** Un codigo postal mal escrito no significa que el servicio este caido. */
    public function testRejectedRequestsDoNotOpenTheCircuit(): void
    {
        $client = $this->client();
        for ($i = 0; $i < 10; $i++) {
            try {
                $client->price('2800');
            } catch (CarrierError) {
                // Rechazado, como se espera
            }
        }

        $this->assertSame(4.95, $client->price('28001'));
    }

    private function client(int $downUntil = 0): CarrierClient
    {
        $this->clock = new SimulatedClock();
        $this->carrier = new CarrierSimulator($this->clock, $downUntil);

        return new CarrierClient($this->carrier, new Retry($this->clock), new CircuitBreaker($this->clock));
    }
}
