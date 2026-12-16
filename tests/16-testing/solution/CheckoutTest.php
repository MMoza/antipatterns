<?php

declare(strict_types=1);

namespace Tests\Testing\solution;

use AntiPatterns\Testing\Checkout;
use AntiPatterns\Testing\PriceList;
use AntiPatterns\Testing\ShopData;
use AntiPatterns\Testing\solution\CouponDiscounts;
use AntiPatterns\Testing\Stock;
use PHPUnit\Framework\TestCase;

/**
 * La misma compra, con las piezas de verdad. Solo se imita lo que esta fuera de la tienda.
 */
class CheckoutTest extends TestCase
{
    private Stock $stock;
    private FakePayments $payments;
    private Checkout $checkout;

    protected function setUp(): void
    {
        // Una base de datos nueva en memoria para cada test
        $db = ShopData::create();

        $this->stock = new Stock($db);
        $this->payments = new FakePayments();
        $this->checkout = new Checkout(
            new PriceList($db),
            new CouponDiscounts(),
            $this->stock,
            $this->payments,
        );
    }

    public function testACouponTakesTenPercentOff(): void
    {
        $this->checkout->buy(productId: 1, units: 2, coupon: 'DIEZ');

        $this->assertSame([45.0], $this->payments->charged);
    }

    public function testWithoutACouponThePriceIsTheSame(): void
    {
        $this->checkout->buy(productId: 1, units: 2, coupon: '');

        $this->assertSame([50.0], $this->payments->charged);
    }

    public function testTheUnitsLeaveTheStock(): void
    {
        $this->checkout->buy(productId: 1, units: 2, coupon: 'DIEZ');

        $this->assertSame(8, $this->stock->of(1));
    }
}
