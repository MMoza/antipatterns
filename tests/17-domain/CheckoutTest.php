<?php

declare(strict_types=1);

namespace Tests\Domain;

use AntiPatterns\Domain\antipattern\Cart;
use AntiPatterns\Domain\antipattern\Checkout;
use PHPUnit\Framework\TestCase;

/**
 * Tests que demuestran los problemas de las reglas escondidas (#99).
 */
class CheckoutTest extends TestCase
{
    public function testTheCartPromisesAPriceAndTheCheckoutChargesAnother(): void
    {
        $this->assertSame(4750.0, (new Cart())->estimate(5000.0));
        $this->assertSame(5000.0, (new Checkout())->total(['subtotal' => 5000.0, 'customer_id' => 1]));
    }

    public function testOneCustomerPaysLessAndTheCartDoesNotKnow(): void
    {
        $this->assertSame(90.0, (new Checkout())->total(['subtotal' => 100.0, 'customer_id' => 42]));
        $this->assertSame(100.0, (new Cart())->estimate(100.0));
    }

    /** Para cambiar la regla hay que encontrar sus copias, y no confundirlas con los gramos. */
    public function testThreeNumbersLookTheSameAndOnlyTwoAreTheRule(): void
    {
        $folder = __DIR__ . '/../../src/17-domain/antipattern';
        $code = file_get_contents("$folder/Checkout.php") . file_get_contents("$folder/Cart.php");

        $this->assertSame(3, preg_match_all('/>=? 5000\b/', $code));
        $this->assertSame(2, preg_match_all('/\$(sub)?total >=? 5000\b/', $code));
    }
}
