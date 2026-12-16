<?php

declare(strict_types=1);

namespace Tests\Team;

use AntiPatterns\Team\antipattern\Checkout;
use AntiPatterns\Team\antipattern\LegacyShipping;
use AntiPatterns\Team\antipattern\Returns;
use PHPUnit\Framework\TestCase;

/**
 * Tests que demuestran los problemas de rodear el fallo en vez de arreglarlo (#101).
 */
class WorkaroundTest extends TestCase
{
    public function testThePatchOnlyWorksForThePackageItWasWrittenFor(): void
    {
        $checkout = new Checkout(new LegacyShipping());

        // 9 euros de las islas + 1 euro por cada kilo que pasa de 10
        $this->assertSame(11.0, $checkout->shipping(12, 'islands'));
        $this->assertSame(17.0, $checkout->shipping(15, 'islands'), 'Deberian ser 14');
        $this->assertSame(9.0, $checkout->shipping(11, 'islands'), 'Deberian ser 10');
    }

    public function testTheShopGivesBackMoreThanTheCustomerPaid(): void
    {
        $legacy = new LegacyShipping();
        $paid = 100.0 + (new Checkout($legacy))->shipping(12, 'islands');
        $refund = (new Returns($legacy))->refund(['products' => 100.0, 'kilos' => 12, 'zone' => 'islands']);

        $this->assertSame(111.0, $paid);
        $this->assertSame(113.0, $refund);
    }
}
