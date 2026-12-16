<?php

declare(strict_types=1);

namespace Tests\Observability;

use AntiPatterns\Concurrency\AtTheSameTime;
use AntiPatterns\Observability\LogFile;
use AntiPatterns\Observability\Orders;
use AntiPatterns\Observability\PaymentGateway;
use AntiPatterns\Observability\solution\Checkout;
use AntiPatterns\Observability\solution\Level;
use AntiPatterns\Observability\solution\Log;
use PHPUnit\Framework\TestCase;

/**
 * Tests de la solucion: menos lineas y todas con sus datos.
 */
class CheckoutSolutionTest extends TestCase
{
    private LogFile $file;

    protected function setUp(): void
    {
        $this->file = new LogFile();
    }

    public function testTheErrorSaysWhatWhereAndWhy(): void
    {
        $this->assertFalse($this->checkout(failing: [7])->buy(Orders::order(7), 'web-1'));

        $this->assertSame([[
            'level' => 'Error',
            'event' => 'payment_failed',
            'request_id' => 'web-1',
            'order_id' => 7,
            'reason' => 'El banco no responde',
            'total' => 45,
        ]], $this->entries());
    }

    public function testOnePurchaseCanBeFollowed(): void
    {
        $checkout = $this->checkout(failing: [2], minimum: Level::Debug);

        AtTheSameTime::run(
            fn() => $checkout->buy(Orders::order(1, 'Ana'), 'web-ana'),
            fn() => $checkout->buy(Orders::order(2, 'Luis'), 'web-luis'),
        );

        $luis = array_filter($this->entries(), fn(array $entry) => $entry['request_id'] === 'web-luis');
        $this->assertSame(['total_calculated', 'payment_failed'], array_column($luis, 'event'));
    }

    public function testSearchingForErrorsReturnsOnlyErrors(): void
    {
        $checkout = $this->checkout(failing: [20, 50, 80]);

        foreach (range(1, 100) as $id) {
            $checkout->buy(Orders::order($id), "web-$id");
        }

        $errors = array_filter($this->entries(), fn(array $entry) => $entry['level'] === 'Error');
        $this->assertSame([20, 50, 80], array_column($errors, 'order_id'));
    }

    public function testEachPurchaseWritesOneLine(): void
    {
        $this->assertTrue($this->checkout()->buy(Orders::order(1), 'web-1'));

        $this->assertSame(['order_paid'], array_column($this->entries(), 'event'));
    }

    public function testTheMinimumLevelDecidesWhatIsSaved(): void
    {
        $this->checkout(minimum: Level::Debug)->buy(Orders::order(1), 'web-1');

        $this->assertSame(['total_calculated', 'order_paid'], array_column($this->entries(), 'event'));
    }

    /** Aunque alguien vuelva a pasar el pedido entero. */
    public function testTheCardIsNeverWritten(): void
    {
        $order = Orders::order(1);

        (new Log($this->file))->info('test', ['card' => $order['card'], 'order' => $order]);

        $this->assertStringNotContainsString(Orders::card(1), $this->file->text());
        $this->assertSame('***', $this->entries()[0]['order']['card']);
    }

    public function testWithDoesNotChangeTheOriginalLog(): void
    {
        $log = new Log($this->file);
        $log->with(['order_id' => 1]);

        $log->info('test');

        $this->assertSame([['level' => 'Info', 'event' => 'test']], $this->entries());
    }

    /** @param list<int> $failing pedidos cuyo pago falla */
    private function checkout(array $failing = [], Level $minimum = Level::Info): Checkout
    {
        $payments = new PaymentGateway(array_map(Orders::card(...), $failing));

        return new Checkout($payments, new Log($this->file, $minimum));
    }

    /** @return list<array<string, mixed>> */
    private function entries(): array
    {
        return array_map(
            fn(string $line): array => json_decode($line, true, flags: JSON_THROW_ON_ERROR),
            $this->file->lines(),
        );
    }
}
