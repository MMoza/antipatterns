<?php

declare(strict_types=1);

namespace Tests\StructureAndArchitecture;

use AntiPatterns\StructureAndArchitecture\Payments;
use AntiPatterns\StructureAndArchitecture\solution\Shopping\AutoCheckout;
use AntiPatterns\StructureAndArchitecture\solution\Shopping\Cart;
use AntiPatterns\StructureAndArchitecture\solution\Shopping\WishList;
use AntiPatterns\StructureAndArchitecture\Stock;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use TypeError;

class WishListTest extends TestCase
{
    private Stock $stock;
    private Payments $payments;
    private Cart $cart;
    private WishList $wishes;

    protected function setUp(): void
    {
        $this->stock = new Stock(['camara' => 1]);
        $this->payments = new Payments();
        $this->cart = new Cart($this->stock, $this->payments);
        $this->wishes = new WishList();
        $this->wishes->add('camara', 300.0);
    }

    public function testAWishDoesNotTouchTheStock(): void
    {
        $this->assertSame(['camara'], $this->wishes->products());
        $this->assertSame(1, $this->stock->available('camara'));
    }

    public function testTheStockIsReservedWhenTheWishGoesToTheCart(): void
    {
        $this->wishes->moveTo($this->cart, 'camara');

        $this->assertSame([], $this->wishes->products());
        $this->assertSame(['camara'], $this->cart->products());
        $this->assertSame(0, $this->stock->available('camara'));
    }

    public function testASoldOutWishStaysOnTheList(): void
    {
        $this->stock->reserve('camara');

        try {
            $this->wishes->moveTo($this->cart, 'camara');
            $this->fail('Tenia que fallar');
        } catch (RuntimeException) {
            $this->assertSame(['camara'], $this->wishes->products());
        }
    }

    public function testAWishListCannotBePaidByMistake(): void
    {
        $this->cart->add('camara', 300.0);

        try {
            (new AutoCheckout())->pay($this->cart, $this->wishes);
            $this->fail('Tenia que fallar');
        } catch (TypeError) {
            $this->assertSame([], $this->payments->charges, 'No se ha cobrado nada a medias');
        }
    }

    public function testTheCartStillWorksAsBefore(): void
    {
        $this->cart->add('camara', 300.0);
        $this->cart->applyCoupon(10);
        $this->cart->checkout();

        $this->assertSame([270.0], $this->payments->charges);
        $this->assertSame([], $this->cart->products());
    }

    public function testRemovingFromTheCartReleasesTheStock(): void
    {
        $this->cart->add('camara', 300.0);
        $this->cart->remove('camara');

        $this->assertSame(1, $this->stock->available('camara'));
    }

    public function testTheWishListCanBeShared(): void
    {
        $this->wishes->add('tripode', 40.0);
        $this->assertSame('Me gustaria: camara, tripode', $this->wishes->shareText());

        $this->wishes->remove('tripode');
        $this->assertSame('Me gustaria: camara', $this->wishes->shareText());
    }
}
