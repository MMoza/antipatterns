<?php

declare(strict_types=1);

namespace Tests\Observability;

use AntiPatterns\Concurrency\AtTheSameTime;
use AntiPatterns\Observability\antipattern\Checkout;
use AntiPatterns\Observability\LogFile;
use AntiPatterns\Observability\Orders;
use AntiPatterns\Observability\PaymentGateway;
use PHPUnit\Framework\TestCase;

/**
 * Tests que demuestran los problemas de escribir mucho y sin orden en el log (#88).
 */
class CheckoutTest extends TestCase
{
    private LogFile $file;

    protected function setUp(): void
    {
        $this->file = new LogFile();
    }

    public function testTheErrorSaysNothing(): void
    {
        $this->assertFalse($this->checkout(failing: [7])->buy(Orders::order(7)));

        $lines = $this->file->lines();
        $this->assertSame('ERROR: algo ha fallado', end($lines));
        $this->assertSame([], $this->file->search('El banco no responde'));
    }

    /** Falle quien falle, el log contiene las mismas lineas al final. */
    public function testWithTwoPurchasesNobodyKnowsWhichOneFailed(): void
    {
        $checkout = $this->checkout(failing: [2]);

        AtTheSameTime::run(
            fn() => $checkout->buy(Orders::order(1, 'Ana')),
            fn() => $checkout->buy(Orders::order(2, 'Luis')),
        );

        $this->assertSame(
            ['Fin del proceso. ERROR: no', 'ERROR: algo ha fallado'],
            array_slice($this->file->lines(), -2),
        );
    }

    public function testSearchingForErrorsReturnsEveryPurchase(): void
    {
        $checkout = $this->checkout(failing: [20, 50, 80]);

        foreach (range(1, 100) as $id) {
            $checkout->buy(Orders::order($id));
        }

        $this->assertCount(100, $this->file->search('ERROR'));
        $this->assertCount(3, $this->file->search('ERROR: algo ha fallado'));
    }

    public function testEachPurchaseWritesThirtyLines(): void
    {
        $this->checkout()->buy(Orders::order(1));

        $this->assertCount(30, $this->file->lines());
    }

    public function testTheCardIsInTheLog(): void
    {
        $this->checkout()->buy(Orders::order(1));

        $this->assertStringContainsString(Orders::card(1), $this->file->text());
        $this->assertStringContainsString('ana@example.com', $this->file->text());
    }

    /** @param list<int> $failing pedidos cuyo pago falla */
    private function checkout(array $failing = []): Checkout
    {
        return new Checkout(new PaymentGateway(array_map(Orders::card(...), $failing)), $this->file);
    }
}
