<?php

declare(strict_types=1);

namespace Tests\Communication;

use AntiPatterns\Common\Database;
use AntiPatterns\Communication\antipattern\OrderPage;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Tests que demuestran los problemas de mezclar HTML y negocio (#35).
 * El pedido 1 es de Ana: 3 tazas con descuento y una lampara, 52 euros.
 */
class OrderPageTest extends TestCase
{
    private PDO $db;
    private OrderPage $page;

    protected function setUp(): void
    {
        Database::reset();
        $db = $this->db = Database::getInstance();
        $db->exec('CREATE TABLE customers (id INTEGER PRIMARY KEY, name TEXT, points INTEGER)');
        $db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, price REAL)');
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, customer_id INTEGER, status TEXT)');
        $db->exec('CREATE TABLE order_lines (order_id INTEGER, product_id INTEGER, quantity INTEGER)');
        $db->exec("INSERT INTO customers VALUES (1, 'Ana', 0), (2, 'Luis', 0)");
        $db->exec("INSERT INTO products VALUES (1, 'Taza', 10.0), (2, 'Lampara', 25.0), (3, 'Sofa', 1250.0)");
        $db->exec("INSERT INTO orders VALUES (1, 1, 'paid'), (2, 2, 'new'), (3, 2, 'new')");
        $db->exec('INSERT INTO order_lines VALUES (1, 1, 3), (1, 2, 1), (2, 3, 1), (3, 1, 1)');

        $this->page = new OrderPage($this->db);
    }

    protected function tearDown(): void
    {
        Database::reset();
    }

    public function testShowsTheOrder(): void
    {
        $html = $this->page->show(1);

        $this->assertStringContainsString('<li>3 x Taza <small>10 % de descuento</small></li>', $html);
        $this->assertStringContainsString('<p>Envio gratis</p>', $html);
        $this->assertStringContainsString('52,00 euros', $html);
    }

    /** Para comprobar una suma hay que buscar dentro del HTML. */
    public function testChargesShippingOnSmallOrders(): void
    {
        $this->assertStringContainsString('<p class="total">14,95 euros</p>', $this->page->show(3));
    }

    public function testEachVisitGivesPoints(): void
    {
        $this->page->show(1);
        $this->page->show(1);
        $this->page->show(1);

        $this->assertSame(30, $this->points());
    }

    /** La pagina dice 52 euros y el correo, 56,95. */
    public function testTheEmailShowsAnotherTotal(): void
    {
        $this->assertStringContainsString('52,00 euros', $this->page->show(1));
        $this->assertStringEndsWith('Total: 56,95 euros', $this->page->buildEmail(1));
    }

    /** "1.250,00" se lee como 1.25. */
    public function testTheAppReadsAWrongTotal(): void
    {
        $this->assertSame(52.0, $this->page->getTotalForApp(1));
        $this->assertSame(1.25, $this->page->getTotalForApp(2));
    }

    public function testAskingForTheTotalAlsoGivesPoints(): void
    {
        $this->page->getTotalForApp(1);

        $this->assertSame(10, $this->points());
    }

    private function points(): int
    {
        return $this->db->query('SELECT points FROM customers WHERE id = 1')->fetchColumn();
    }
}
