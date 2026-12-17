<?php

declare(strict_types=1);

namespace Tests\StateAndCoupling;

use AntiPatterns\StateAndCoupling\solution\Orders\GiftPreview;
use AntiPatterns\StateAndCoupling\solution\Orders\Order;
use PHPUnit\Framework\TestCase;

class OrderTest extends TestCase
{
    /** Da igual quien vaya antes: cada uno tiene su pedido. */
    public function testEachCustomerHasTheirOwnOrder(): void
    {
        $ana = (new Order('Ana'))->with('Silla', 100.0)->withCoupon(20);
        $luis = (new Order('Luis'))->with('Lampara', 50.0);

        $this->assertSame('Ana: 80 euros', $ana->summary());
        $this->assertSame('Luis: 50 euros', $luis->summary());
    }

    public function testAskingTwiceGivesTheSameTotal(): void
    {
        $order = (new Order('Ana'))->with('Silla', 100.0)->withCoupon(20);

        $this->assertSame(80.0, $order->total());
        $this->assertSame(80.0, $order->total());
    }

    public function testAChangeLeavesTheFirstOrderAsItWas(): void
    {
        $order = (new Order('Ana'))->with('Silla', 100.0);
        $cheaper = $order->withCoupon(20);

        $this->assertSame([100.0, 80.0], [$order->total(), $cheaper->total()]);
    }

    public function testAPreviewDoesNotTouchTheOrder(): void
    {
        $order = (new Order('Ana'))->with('Silla', 100.0);

        $this->assertSame('Silla, Papel de regalo', (new GiftPreview())->show($order));
        $this->assertSame(['Silla'], $order->products());
    }
}
