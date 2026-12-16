<?php

declare(strict_types=1);

namespace Tests\Concurrency;

use AntiPatterns\Common\Database;
use AntiPatterns\Concurrency\antipattern\Checkout as OldCheckout;
use AntiPatterns\Concurrency\AtTheSameTime;
use AntiPatterns\Concurrency\SlowServices;
use AntiPatterns\Concurrency\solution\Checkout;
use AntiPatterns\Concurrency\solution\StoreSchema;
use PDOException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Tests de la solucion: el mismo orden de peticiones, sin ventas de mas.
 */
class CheckoutSolutionTest extends TestCase
{
    use Store;

    private SlowServices $services;

    protected function setUp(): void
    {
        Database::reset();
        $this->db = Database::getInstance();
        StoreSchema::create($this->db);
        $this->fill();
    }

    public function testTheLastUnitIsSoldOnce(): void
    {
        $checkout = $this->checkout();

        $results = AtTheSameTime::run(
            fn() => $checkout->buy('Ana', 1),
            fn() => $checkout->buy('Luis', 1),
        );

        $this->assertSame([true, false], $results);
        $this->assertSame(0, $this->stock(1));
        $this->assertSame(1, $this->orders());
        $this->assertSame(['Ana' => 25.0], $this->services->charged());
    }

    public function testARejectedPaymentReturnsTheUnit(): void
    {
        $checkout = $this->checkout(paymentsFail: true);

        try {
            $checkout->buy('Ana', 1);
            $this->fail('El pago se rechaza');
        } catch (RuntimeException) {
            $this->assertSame(1, $this->stock(1));
            $this->assertSame(0, $this->orders());
        }
    }

    public function testNoSaleIsLost(): void
    {
        $checkout = $this->checkout();

        AtTheSameTime::run(
            fn() => $checkout->buy('Ana', 2),
            fn() => $checkout->addStock(2, 5),
        );

        $this->assertSame(14, $this->stock(2));
    }

    public function testAGiftCardIsUsedOnce(): void
    {
        $checkout = $this->checkout();

        $results = AtTheSameTime::run(
            fn() => $checkout->redeemGiftCard('Ana', 1),
            fn() => $checkout->redeemGiftCard('Ana', 1),
        );

        $this->assertSame([true, false], $results);
        $this->assertSame(['Ana' => -50.0], $this->services->charged());
    }

    public function testAFailedCreditLeavesTheGiftCardUnused(): void
    {
        $checkout = $this->checkout(paymentsFail: true);

        try {
            $checkout->redeemGiftCard('Ana', 1);
            $this->fail('El abono falla');
        } catch (RuntimeException) {
            $this->assertSame(0, $this->db->query('SELECT used FROM gift_cards')->fetchColumn());
        }
    }

    /** Con el codigo antiguo, la tabla rechaza la segunda venta. */
    public function testTheTableNeverGoesBelowZero(): void
    {
        $services = new SlowServices();
        $old = new OldCheckout($this->db, $services, $services);

        try {
            AtTheSameTime::run(fn() => $old->buy('Ana', 1), fn() => $old->buy('Luis', 1));
            $this->fail('La tabla no acepta -1');
        } catch (PDOException) {
            $this->assertSame(0, $this->stock(1));
            $this->assertSame(1, $this->orders());
            // Pero Luis ya ha pagado: la tabla sola no basta
            $this->assertArrayHasKey('Luis', $services->charged());
        }
    }

    private function checkout(bool $paymentsFail = false): Checkout
    {
        $this->services = new SlowServices($paymentsFail);

        return new Checkout($this->db, $this->services, $this->services);
    }
}
