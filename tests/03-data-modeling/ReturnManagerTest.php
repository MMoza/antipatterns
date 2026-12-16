<?php

declare(strict_types=1);

namespace Tests\DataModeling;

use AntiPatterns\Common\Database;
use AntiPatterns\DataModeling\antipattern\ReturnManager;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Tests que demuestran los problemas de usar solo tipos basicos (#17).
 * Todos pasan: el codigo funciona, pero acepta datos equivocados.
 */
class ReturnManagerTest extends TestCase
{
    private PDO $db;
    private ReturnManager $returns;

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

        $this->returns = new ReturnManager($this->db);
    }

    protected function tearDown(): void
    {
        Database::reset();
    }

    public function testRequestsAReturn(): void
    {
        $result = $this->returns->requestReturn(7, 12, 1, '2026-04-05');

        $this->assertSame(['success' => true, 'return_id' => 1], $result);
        $this->assertCount(1, $this->returns->getOpenReturns());
    }

    public function testRejectsAReturnThatBreaksTheRules(): void
    {
        $this->assertSame('Cantidad no valida', $this->returns->requestReturn(7, 12, 0, '2026-04-05')['error']);
        $this->assertSame('No se compraron tantas unidades', $this->returns->requestReturn(7, 12, 2, '2026-04-05')['error']);
        $this->assertSame('El pedido no tiene ese producto', $this->returns->requestReturn(7, 99, 1, '2026-04-05')['error']);
        $this->assertSame('Fuera de plazo', $this->returns->requestReturn(7, 12, 1, '2026-05-04')['error']);
    }

    /** Ana devuelve el producto 12 del pedido 7, pero alguien cambia el orden. */
    public function testSwappedIdsReturnAnotherCustomersOrder(): void
    {
        $result = $this->returns->requestReturn(12, 7, 1, '2026-04-05');

        $this->assertTrue($result['success']);
        $owner = $this->db->query('SELECT o.customer FROM returns r JOIN orders o ON o.id = r.order_id')->fetchColumn();
        $this->assertSame('Luis', $owner);
    }

    /** El 4 de mayo han pasado 45 dias. Escrito como 04/05/2026 cuenta 16. */
    public function testAmbiguousDateAcceptsALateReturn(): void
    {
        $this->assertFalse($this->returns->isWithinDeadline('2026-03-20', '2026-05-04'));
        $this->assertTrue($this->returns->isWithinDeadline('2026-03-20', '04/05/2026'));
    }

    /** Un texto que no es una fecha tambien se acepta: strtotime() devuelve false. */
    public function testAnyTextPassesAsADate(): void
    {
        $this->assertTrue($this->returns->isWithinDeadline('2026-03-20', 'manana por la tarde'));
    }

    public function testUnknownStatusMakesTheReturnDisappear(): void
    {
        $this->returns->requestReturn(7, 12, 1, '2026-04-05');

        $this->returns->changeStatus(1, 9);

        $this->assertSame('Desconocido', $this->returns->getStatusLabel(9));
        $this->assertCount(0, $this->returns->getOpenReturns());
    }

    public function testRejectedReturnCanEndUpRefunded(): void
    {
        $this->returns->requestReturn(7, 12, 1, '2026-04-05');

        $this->returns->changeStatus(1, 4);
        $this->returns->changeStatus(1, 3);

        $status = (int) $this->db->query('SELECT status FROM returns WHERE id = 1')->fetchColumn();
        $this->assertSame('Reembolsada', $this->returns->getStatusLabel($status));
    }

    /** 39.99 + 19.99 = 59.980000000000004, mas que los 59.98 pagados. */
    public function testFloatRoundingRejectsAValidRefund(): void
    {
        $this->assertTrue($this->returns->refund(7, 39.99)['success']);
        $this->assertSame('El reembolso supera lo pagado', $this->returns->refund(7, 19.99)['error']);
    }

    /** refund() valida el importe, pero refundAsCourtesy() lo olvida. */
    public function testOneMethodForgetsToValidateTheAmount(): void
    {
        $this->assertSame('Importe no valido', $this->returns->refund(7, -10.0)['error']);

        $result = $this->returns->refundAsCourtesy(7, -10.0);

        $this->assertTrue($result['success']);
        $this->assertSame(-10.0, $result['refunded']);
    }
}
