<?php

declare(strict_types=1);

namespace Tests\Testing\antipattern;

use AntiPatterns\Testing\Checkout;
use AntiPatterns\Testing\Discounts;
use AntiPatterns\Testing\PaymentGateway;
use AntiPatterns\Testing\PriceList;
use AntiPatterns\Testing\Stock;
use PHPUnit\Framework\TestCase;

/**
 * Antipatron #97 - Mock Everything Syndrome.
 *
 * Todo lo que rodea a Checkout es de mentira. El test pasa aunque la tienda cobre mal.
 */
class CheckoutTest extends TestCase
{
    public function testBuyingWithACoupon(): void
    {
        // #97: ninguna pieza es de verdad
        $prices = $this->createMock(PriceList::class);
        $discounts = $this->createMock(Discounts::class);
        $stock = $this->createMock(Stock::class);
        $payments = $this->createMock(PaymentGateway::class);

        // El test pone las respuestas que luego va a comprobar
        $prices->expects($this->once())->method('of')->with(1)->willReturn(25.0);
        $discounts->expects($this->once())->method('apply')->with(50.0, 'DIEZ')->willReturn(45.0);

        // Comprueba que se llama, no cuanto stock queda
        $stock->expects($this->once())->method('remove')->with(1, 2);
        $payments->expects($this->once())->method('charge')->with(45.0);

        $checkout = new Checkout($prices, $discounts, $stock, $payments);

        $this->assertSame(45.0, $checkout->buy(1, 2, 'DIEZ'));
    }
}
