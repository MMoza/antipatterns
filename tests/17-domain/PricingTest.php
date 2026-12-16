<?php

declare(strict_types=1);

namespace Tests\Domain;

use AntiPatterns\Domain\solution\AgreementDiscount;
use AntiPatterns\Domain\solution\Cart;
use AntiPatterns\Domain\solution\Checkout;
use AntiPatterns\Domain\solution\Price;
use AntiPatterns\Domain\solution\Pricing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Las reglas del negocio, escritas como ejemplos. Si alguien cambia una, un test avisa.
 */
class PricingTest extends TestCase
{
    /** El pedido grande empieza en 5000 euros, incluidos. */
    #[DataProvider('ordersAroundTheLimit')]
    public function testALargeOrderHasFivePercentOff(float $subtotal, float $expected): void
    {
        $this->assertSame($expected, $this->price($subtotal)->total);
    }

    public static function ordersAroundTheLimit(): array
    {
        return [
            'un euro menos' => [4999.0, 4999.0],
            'justo en el limite' => [5000.0, 4750.0],
            'el doble' => [10000.0, 9500.0],
        ];
    }

    public function testTheAgreementIsOnlyForItsCustomer(): void
    {
        $this->assertSame(90.0, $this->price(100.0, customerId: 42)->total);
        $this->assertSame(100.0, $this->price(100.0, customerId: 41)->total);
    }

    public function testThePriceExplainsItself(): void
    {
        $price = $this->price(6000.0, customerId: 42);

        $this->assertSame(5130.0, $price->total);
        $this->assertSame(['Pedido grande: -5 %', 'Acuerdo con el cliente: -10 %'], $price->reasons);
    }

    public function testTheCartAndTheCheckoutAgree(): void
    {
        $pricing = Pricing::ofTheShop();

        foreach ([100.0, 4999.0, 5000.0, 6000.0] as $subtotal) {
            $this->assertEquals(
                (new Cart($pricing))->estimate($subtotal, 42),
                (new Checkout($pricing))->total(['subtotal' => $subtotal, 'customer_id' => 42]),
            );
        }
    }

    public function testANewRuleDoesNotChangeTheCalculation(): void
    {
        $pricing = new Pricing([new AgreementDiscount(customerId: 7, percent: 20)]);

        $this->assertSame(80.0, $pricing->price(100.0, 7)->total);
    }

    public function testThePackageWeightIsAnotherRule(): void
    {
        $checkout = new Checkout(Pricing::ofTheShop());

        $this->assertSame(5.0, $checkout->shipping(5000));
        $this->assertSame(12.0, $checkout->shipping(5001));
    }

    private function price(float $subtotal, int $customerId = 1): Price
    {
        return Pricing::ofTheShop()->price($subtotal, $customerId);
    }
}
