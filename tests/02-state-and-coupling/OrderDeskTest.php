<?php

declare(strict_types=1);

namespace Tests\StateAndCoupling;

use AntiPatterns\StateAndCoupling\antipattern\Orders\GiftPreview;
use AntiPatterns\StateAndCoupling\antipattern\Orders\OrderDesk;
use PHPUnit\Framework\TestCase;

/**
 * Tests que demuestran los problemas de compartir datos que cambian (#9).
 */
class OrderDeskTest extends TestCase
{
    /** La misma compra cuesta distinto segun quien ha venido antes. */
    public function testThePriceDependsOnThePreviousCustomer(): void
    {
        $this->assertSame('Luis: 50 euros', $this->sellALampToLuis(new OrderDesk()));

        $desk = new OrderDesk();
        $desk->start('Ana');
        $desk->add('Silla', 100.0);
        $desk->applyCoupon(20);

        $this->assertSame('Ana: 80 euros', $desk->summary());
        $this->assertSame('Luis: 40 euros', $this->sellALampToLuis($desk));
    }

    public function testAskingTwiceGivesAnotherTotal(): void
    {
        $desk = new OrderDesk();
        $desk->start('Ana');
        $desk->add('Silla', 100.0);
        $desk->applyCoupon(20);

        $this->assertSame(80.0, $desk->total());
        $this->assertSame(64.0, $desk->total());
    }

    public function testAPreviewChangesTheOrder(): void
    {
        $desk = new OrderDesk();
        $desk->start('Ana');
        $desk->add('Silla', 100.0);
        (new GiftPreview())->show($desk);

        $this->assertSame(['Silla', 'Papel de regalo'], (array) $desk->products());
    }

    private function sellALampToLuis(OrderDesk $desk): string
    {
        $desk->start('Luis');
        $desk->add('Lampara', 50.0);

        return $desk->summary();
    }
}
