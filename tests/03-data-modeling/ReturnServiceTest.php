<?php

declare(strict_types=1);

namespace Tests\DataModeling;

use AntiPatterns\Common\Database;
use AntiPatterns\DataModeling\solution\ReturnService;
use AntiPatterns\DataModeling\solution\ReturnStatus;
use AntiPatterns\DataModeling\solution\ValueObjects\CalendarDate;
use AntiPatterns\DataModeling\solution\ValueObjects\Money;
use AntiPatterns\DataModeling\solution\ValueObjects\OrderId;
use AntiPatterns\DataModeling\solution\ValueObjects\ProductId;
use AntiPatterns\DataModeling\solution\ValueObjects\ReturnId;
use DomainException;
use PDO;
use PHPUnit\Framework\TestCase;
use TypeError;

/**
 * Tests de la solucion: los mismos casos, con tipos propios.
 */
class ReturnServiceTest extends TestCase
{
    private PDO $db;
    private ReturnService $returns;

    protected function setUp(): void
    {
        Database::reset();
        $this->db = Database::getInstance();
        $this->db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, customer TEXT, total REAL, delivered_at TEXT)');
        $this->db->exec('CREATE TABLE order_lines (order_id INTEGER, product_id INTEGER, quantity INTEGER, unit_price REAL)');
        $this->db->exec('CREATE TABLE returns (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, product_id INTEGER, quantity INTEGER, status INTEGER, requested_at TEXT)');
        $this->db->exec('CREATE TABLE refunds (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, amount REAL)');

        // El pedido 7 tiene el producto 12, y el pedido 12 (de otra persona) tiene el producto 7
        $this->db->exec("INSERT INTO orders VALUES (7, 'Ana', 59.98, '2026-03-20'), (12, 'Luis', 25.00, '2026-03-20')");
        $this->db->exec('INSERT INTO order_lines VALUES (7, 12, 1, 39.99), (7, 15, 1, 19.99), (12, 7, 1, 25.00)');

        $this->returns = new ReturnService($this->db);
    }

    protected function tearDown(): void
    {
        Database::reset();
    }

    public function testRequestsAReturn(): void
    {
        $id = $this->requestReturn('2026-04-05');

        $this->assertSame(1, $id->value);
        $this->assertSame(ReturnStatus::Requested, $this->returns->getStatus($id));
    }

    public function testSwappedIdsDoNotRun(): void
    {
        $this->expectException(TypeError::class);

        $this->returns->requestReturn(new ProductId(12), new OrderId(7), 1, CalendarDate::fromString('2026-04-05'));
    }

    public function testRejectsAReturnAfterTheDeadline(): void
    {
        $this->expectExceptionObject(new DomainException('Fuera de plazo'));

        $this->requestReturn('2026-05-04');
    }

    public function testAcceptsAReturnOnTheLastDay(): void
    {
        $this->assertSame(1, $this->requestReturn('2026-04-19')->value);
    }

    public function testRejectsMoreUnitsThanBought(): void
    {
        $this->expectExceptionObject(new DomainException('No se compraron tantas unidades'));

        $this->returns->requestReturn(new OrderId(7), new ProductId(12), 2, CalendarDate::fromString('2026-04-05'));
    }

    public function testFollowsTheAllowedStatusChanges(): void
    {
        $id = $this->requestReturn('2026-04-05');

        $this->returns->changeStatus($id, ReturnStatus::Approved);
        $this->returns->changeStatus($id, ReturnStatus::Refunded);

        $this->assertSame(ReturnStatus::Refunded, $this->returns->getStatus($id));
    }

    public function testRejectedReturnCannotBeRefunded(): void
    {
        $id = $this->requestReturn('2026-04-05');
        $this->returns->changeStatus($id, ReturnStatus::Rejected);

        $this->expectExceptionObject(new DomainException('No se puede pasar de Rechazada a Reembolsada'));

        $this->returns->changeStatus($id, ReturnStatus::Refunded);
    }

    public function testRefundsTheWholeOrderInTwoParts(): void
    {
        $this->returns->refund(new OrderId(7), Money::fromAmount(39.99));
        $refunded = $this->returns->refund(new OrderId(7), Money::fromAmount(19.99));

        $this->assertSame(5998, $refunded->cents);
    }

    public function testDoesNotRefundMoreThanPaid(): void
    {
        $this->expectExceptionObject(new DomainException('El reembolso supera lo pagado'));

        $this->returns->refund(new OrderId(7), Money::fromAmount(59.99));
    }

    private function requestReturn(string $date): ReturnId
    {
        return $this->returns->requestReturn(
            new OrderId(7),
            new ProductId(12),
            1,
            CalendarDate::fromString($date),
        );
    }
}
