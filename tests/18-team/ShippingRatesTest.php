<?php

declare(strict_types=1);

namespace Tests\Team;

use AntiPatterns\Team\antipattern\LegacyShipping;
use AntiPatterns\Team\solution\Checkout;
use AntiPatterns\Team\solution\Returns;
use AntiPatterns\Team\solution\ShippingRates;
use PHPUnit\Framework\TestCase;

class ShippingRatesTest extends TestCase
{
    /** 40 paquetes por la clase antigua y por la nueva. Solo cambia lo que estaba mal. */
    public function testOnlyTheKnownErrorChanges(): void
    {
        $legacy = new LegacyShipping();
        $rates = new ShippingRates();
        $changed = [];

        foreach (['mainland', 'islands'] as $zone) {
            foreach (range(1, 20) as $kilos) {
                if ($legacy->calc($kilos, $zone) !== $rates->cost($kilos, $zone)) {
                    $changed[] = "$zone $kilos";
                }
            }
        }

        // Los 10 paquetes a las islas que pasan de 10 kilos
        $this->assertSame(array_map(fn (int $kilos) => "islands $kilos", range(11, 20)), $changed);
    }

    public function testTheExtraKilosArePaidOnce(): void
    {
        $checkout = new Checkout(new ShippingRates());

        $this->assertSame(10.0, $checkout->shipping(11, 'islands'));
        $this->assertSame(11.0, $checkout->shipping(12, 'islands'));
        $this->assertSame(14.0, $checkout->shipping(15, 'islands'));
    }

    public function testTheCustomerGetsBackWhatTheyPaid(): void
    {
        $shipping = (new Checkout(new ShippingRates()))->shipping(12, 'islands');
        $refund = (new Returns())->refund(['products' => 100.0, 'shipping' => $shipping]);

        $this->assertSame(111.0, $refund);
    }

    /** Un pedido cobrado con la tarifa antigua tambien recupera lo que pago. */
    public function testAnOldOrderGetsBackItsOldPrice(): void
    {
        $this->assertSame(117.0, (new Returns())->refund(['products' => 100.0, 'shipping' => 17.0]));
    }
}
