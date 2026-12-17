<?php

declare(strict_types=1);

namespace Tests\StructureAndArchitecture;

use AntiPatterns\StructureAndArchitecture\antipattern\Shopping\AutoCheckout;
use AntiPatterns\StructureAndArchitecture\antipattern\Shopping\Cart;
use AntiPatterns\StructureAndArchitecture\antipattern\Shopping\WishList;
use AntiPatterns\StructureAndArchitecture\Payments;
use AntiPatterns\StructureAndArchitecture\Stock;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * Tests que demuestran los problemas de heredar solo para reutilizar (#3).
 */
class InheritedWishListTest extends TestCase
{
    public function testAWishLeavesTheProductSoldOut(): void
    {
        $stock = new Stock(['camara' => 1]);
        $payments = new Payments();
        (new WishList($stock, $payments))->add('camara', 300.0);

        $this->assertSame(0, $stock->available('camara'));
        $this->expectExceptionMessage('camara esta agotado');
        (new Cart($stock, $payments))->add('camara', 300.0);
    }

    public function testAWishListAcceptsCoupons(): void
    {
        $wishes = new WishList(new Stock([]), new Payments());
        $wishes->applyCoupon(10);

        $this->assertInstanceOf(Cart::class, $wishes);
    }

    public function testOneWishListStopsThePaymentsOfTheOthers(): void
    {
        $payments = new Payments();
        $stock = new Stock(['camara' => 3]);
        $carts = [new Cart($stock, $payments), new WishList($stock, $payments), new Cart($stock, $payments)];

        foreach ($carts as $cart) {
            $cart->add('camara', 300.0);
        }

        try {
            (new AutoCheckout())->pay(...$carts);
            $this->fail('Tenia que fallar');
        } catch (LogicException) {
            $this->assertSame([300.0], $payments->charges, 'El tercero se queda sin pagar');
            $this->assertSame(['camara'], $carts[2]->products());
        }
    }
}
