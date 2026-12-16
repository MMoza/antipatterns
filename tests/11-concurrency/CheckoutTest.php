<?php

declare(strict_types=1);

namespace Tests\Concurrency;

use AntiPatterns\Common\Database;
use AntiPatterns\Concurrency\antipattern\Checkout;
use AntiPatterns\Concurrency\AtTheSameTime;
use AntiPatterns\Concurrency\SlowServices;
use PHPUnit\Framework\TestCase;

/**
 * Tests que demuestran los problemas de comprobar y actuar por separado (#82).
 */
class CheckoutTest extends TestCase
{
    use Store;

    private SlowServices $services;
    private Checkout $checkout;

    protected function setUp(): void
    {
        Database::reset();
        $this->db = Database::getInstance();
        $this->db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, price REAL, stock INTEGER)');
        $this->db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, customer TEXT, product_id INTEGER)');
        $this->db->exec('CREATE TABLE gift_cards (id INTEGER PRIMARY KEY, amount REAL, used INTEGER DEFAULT 0)');
        $this->fill();
        $this->services = new SlowServices();
        $this->checkout = new Checkout($this->db, $this->services, $this->services);
    }

    /** De uno en uno funciona, y por eso el fallo no se ve al probar. */
    public function testOneAfterAnotherWorks(): void
    {
        $this->assertTrue($this->checkout->buy('Ana', 1));
        $this->assertFalse($this->checkout->buy('Luis', 1));
        $this->assertSame(0, $this->stock(1));
    }

    public function testTheLastUnitIsSoldTwice(): void
    {
        $results = AtTheSameTime::run(
            fn() => $this->checkout->buy('Ana', 1),
            fn() => $this->checkout->buy('Luis', 1),
        );

        $this->assertSame([true, true], $results);
        $this->assertSame(-1, $this->stock(1));
        $this->assertSame(2, $this->orders());
        $this->assertSame(['Ana' => 25.0, 'Luis' => 25.0], $this->services->charged());
    }

    /** 10 - 1 + 5 deberia dar 14. */
    public function testASaleDisappearsFromTheStock(): void
    {
        AtTheSameTime::run(
            fn() => $this->checkout->buy('Ana', 2),
            fn() => $this->checkout->addStock(2, 5),
        );

        $this->assertSame(15, $this->stock(2));
    }

    public function testAGiftCardIsUsedTwice(): void
    {
        AtTheSameTime::run(
            fn() => $this->checkout->redeemGiftCard('Ana', 1),
            fn() => $this->checkout->redeemGiftCard('Ana', 1),
        );

        $this->assertSame(['Ana' => -100.0], $this->services->charged());
    }
}
