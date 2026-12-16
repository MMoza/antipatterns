<?php

declare(strict_types=1);

namespace Tests\Deployment;

use AntiPatterns\Deployment\Carrier;
use AntiPatterns\Deployment\Mailer;
use AntiPatterns\Deployment\solution\Checkout;
use AntiPatterns\Deployment\solution\Feature;
use AntiPatterns\Deployment\solution\Features;
use PHPUnit\Framework\TestCase;
use ValueError;

/**
 * Tests de la solucion: cada funcion se prueba encendida y apagada.
 */
class CheckoutSolutionTest extends TestCase
{
    private const ORDER = ['id' => 7, 'customer_id' => 1, 'email' => 'ana@example.com', 'total' => 50.0];

    private Mailer $mailer;

    protected function setUp(): void
    {
        $this->mailer = new Mailer();
    }

    public function testEverythingOff(): void
    {
        $this->assertSame(['total' => 50.0, 'carrier' => null], $this->buyWith([]));
        $this->assertSame([], $this->mailer->sent());
    }

    public function testShippingIsChargedWhenItIsOn(): void
    {
        $this->assertSame(
            ['total' => 55.0, 'carrier' => 'Envio del pedido 7'],
            $this->buyWith(['shipping' => 100]),
        );
    }

    public function testTheDiscountDoesNotTouchTheShippingPrice(): void
    {
        $this->assertSame(50.0, $this->buyWith(['new_discount' => 100, 'shipping' => 100])['total']);
    }

    public function testTheEmailIsSentWhenItIsOn(): void
    {
        $this->buyWith(['confirmation_email' => 100]);

        $this->assertSame(['ana@example.com: pedido 7 confirmado'], $this->mailer->sent());
    }

    public function testChangingTheFileChangesTheFeatures(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'features');

        file_put_contents($path, '{"shipping": 0}');
        $this->assertFalse(Features::fromFile($path)->isOn(Feature::Shipping, 1));

        file_put_contents($path, '{"shipping": 100}');
        $this->assertTrue(Features::fromFile($path)->isOn(Feature::Shipping, 1));
        unlink($path);
    }

    public function testOnlySomeCustomersSeeTheDiscount(): void
    {
        $seenBy = fn(int $percentage): array => array_filter(
            range(1, 1000),
            fn(int $id): bool => (new Features(['new_discount' => $percentage]))->isOn(Feature::NewDiscount, $id),
        );

        $this->assertEqualsWithDelta(100, count($seenBy(10)), 25);
        // Al subir al 50 %, nadie pierde el descuento que ya tenia
        $this->assertSame([], array_diff($seenBy(10), $seenBy(50)));
        $this->assertCount(1000, $seenBy(100));
    }

    public function testATypoInTheFileIsAnError(): void
    {
        $this->expectException(ValueError::class);

        new Features(['shiping' => 100]);
    }

    public function testEachFeatureHasAnEndDate(): void
    {
        $this->assertSame([], Feature::expired('2027-01-31'));
        $this->assertSame([Feature::Shipping, Feature::ConfirmationEmail], Feature::expired('2027-02-01'));
    }

    /** @param array<string, int> $percentages */
    private function buyWith(array $percentages): array
    {
        return (new Checkout(new Carrier(), $this->mailer, new Features($percentages)))->buy(self::ORDER);
    }
}
