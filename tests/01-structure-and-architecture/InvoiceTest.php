<?php

declare(strict_types=1);

namespace Tests\StructureAndArchitecture;

use AntiPatterns\Common\Database;
use AntiPatterns\Common\QueryCounter;
use AntiPatterns\StructureAndArchitecture\antipattern\Billing\Invoice as HeavyInvoice;
use AntiPatterns\StructureAndArchitecture\solution\Billing\Invoice;
use AntiPatterns\StructureAndArchitecture\solution\Billing\InvoiceDesk;
use AntiPatterns\StructureAndArchitecture\solution\Billing\Order;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * La misma factura, con el constructor que lo hace todo (#4) y con el que solo guarda.
 * La ultima factura emitida es la 40.
 */
class InvoiceTest extends TestCase
{
    private PDO $db;
    private QueryCounter $queries;

    protected function setUp(): void
    {
        Database::reset();
        $this->db = Database::getInstance();
        $this->db->exec('CREATE TABLE shop (name TEXT)');
        $this->db->exec('CREATE TABLE counters (last_invoice INTEGER)');
        $this->db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, price REAL, quantity INTEGER, tax INTEGER)');
        $this->db->exec("INSERT INTO shop VALUES ('Mi tienda')");
        $this->db->exec('INSERT INTO counters VALUES (40)');
        $this->db->exec('INSERT INTO orders VALUES (1, 50, 2, 21), (2, 10, 1, 21), (3, 20, 1, 10)');
        $this->queries = new QueryCounter($this->db);
    }

    protected function tearDown(): void
    {
        Database::reset();
    }

    public function testLookingAtThreeTotalsSpendsThreeNumbers(): void
    {
        foreach ([1, 2, 3] as $orderId) {
            (new HeavyInvoice($orderId))->total();
        }

        $this->assertSame(12, $this->queries->count());
        $this->assertSame(43, $this->lastInvoice());
        $this->assertSame('Mi tienda. Factura 44. Total: 121 euros', (new HeavyInvoice(1))->text());
    }

    public function testAMissingOrderAlsoSpendsANumber(): void
    {
        try {
            new HeavyInvoice(99);
            $this->fail('Tenia que fallar');
        } catch (RuntimeException) {
            $this->assertSame(41, $this->lastInvoice());
        }
    }

    public function testLookingAtATotalSpendsNothing(): void
    {
        $desk = new InvoiceDesk($this->db);
        $totals = array_map(fn (int $id) => $desk->findOrder($id)->total(), [1, 2, 3]);

        $this->assertSame([121.0, 12.1, 22.0], $totals);
        $this->assertSame(3, $this->queries->count());
        $this->assertSame(40, $this->lastInvoice());
    }

    public function testIssuingSpendsOneNumber(): void
    {
        $invoice = (new InvoiceDesk($this->db))->issue(1);

        $this->assertSame('Mi tienda. Factura 41. Total: 121 euros', $invoice->text());
        $this->assertSame(41, $this->lastInvoice());
    }

    public function testAMissingOrderSpendsNothing(): void
    {
        try {
            (new InvoiceDesk($this->db))->issue(99);
            $this->fail('Tenia que fallar');
        } catch (RuntimeException) {
            $this->assertSame(40, $this->lastInvoice());
        }
    }

    /** Sin tablas: basta con darle los datos. */
    public function testAnInvoiceCanBeCreatedByHand(): void
    {
        $invoice = new Invoice(7, 'Otra tienda', new Order(id: 1, price: 50.0, quantity: 2, tax: 21));

        $this->assertSame('Otra tienda. Factura 7. Total: 121 euros', $invoice->text());
        $this->assertSame(0, $this->queries->count());
    }

    private function lastInvoice(): int
    {
        return $this->db->query('SELECT last_invoice FROM counters')->fetchColumn();
    }
}
