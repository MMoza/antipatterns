<?php

declare(strict_types=1);

namespace Tests\Testing;

use AntiPatterns\Testing\antipattern\CouponDiscounts;
use AntiPatterns\Testing\Checkout;
use AntiPatterns\Testing\Experiment;
use AntiPatterns\Testing\PriceList;
use AntiPatterns\Testing\ShopData;
use AntiPatterns\Testing\Stock;
use PHPUnit\Framework\TestCase;
use Tests\Testing\solution\FakePayments;

/**
 * Tests de los tests: se cambia el codigo y se mira que color dan (#97).
 */
class WhatTheTestsSeeTest extends TestCase
{
    public function testTheShopChargesFiveEurosAndTheMockedTestIsGreen(): void
    {
        $db = ShopData::create();
        $payments = new FakePayments();
        $checkout = new Checkout(new PriceList($db), new CouponDiscounts(), new Stock($db), $payments);

        $checkout->buy(1, 2, 'DIEZ');

        $this->assertSame([5.0], $payments->charged);
        $this->assertTrue(Experiment::passes('antipattern'));
    }

    public function testTheMockedTestFailsWhenOnlyTheInsideChanges(): void
    {
        $this->assertFalse(Experiment::passes('antipattern', Experiment::REWRITTEN_CHECKOUT));
    }

    public function testTheRealTestFindsTheBrokenCoupon(): void
    {
        $this->assertTrue(Experiment::passes('solution'));
        $this->assertFalse(Experiment::passes('solution', Experiment::BROKEN_COUPON));
    }

    public function testTheRealTestAcceptsTheRewrittenCheckout(): void
    {
        $this->assertTrue(Experiment::passes('solution', Experiment::REWRITTEN_CHECKOUT));
    }
}
