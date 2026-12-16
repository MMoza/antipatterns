<?php

declare(strict_types=1);

namespace Tests\Communication;

use AntiPatterns\Common\Database;
use AntiPatterns\Communication\solution\Order;
use AntiPatterns\Communication\solution\OrderController;
use AntiPatterns\Communication\solution\OrderEmailView;
use AntiPatterns\Communication\solution\OrderLine;
use AntiPatterns\Communication\solution\OrderPageView;
use AntiPatterns\Communication\solution\OrderRepository;
use AntiPatterns\Communication\solution\PayOrder;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Los mismos pedidos que en OrderPageTest, con cada parte en su sitio.
 */
class OrderControllerTest extends TestCase
{
    private PDO $db;
    private OrderController $controller;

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
        $db->exec("INSERT INTO orders VALUES (1, 1, 'new'), (2, 2, 'new'), (3, 2, 'new')");
        $db->exec('INSERT INTO order_lines VALUES (1, 1, 3), (1, 2, 1), (2, 3, 1), (3, 1, 1)');

        $this->controller = new OrderController(
            new OrderRepository($this->db),
            new OrderPageView(),
            new OrderEmailView(),
        );
    }

    protected function tearDown(): void
    {
        Database::reset();
    }

    /** Las reglas se prueban sin base de datos y sin HTML. */
    public function testTheRulesWorkOnTheirOwn(): void
    {
        $big = new Order(1, 'Ana', [new OrderLine('Taza', 3, 10.0), new OrderLine('Lampara', 1, 25.0)]);
        $small = new Order(3, 'Luis', [new OrderLine('Taza', 1, 10.0)]);

        $this->assertSame(0.0, $big->shippingCost());
        $this->assertSame(52.0, $big->total());
        $this->assertSame(14.95, $small->total());
    }

    public function testShowsTheOrder(): void
    {
        $html = $this->controller->page(1);

        $this->assertStringContainsString('<li>3 x Taza <small>10 % de descuento</small></li>', $html);
        $this->assertStringContainsString('<p>Envio gratis</p>', $html);
        $this->assertStringContainsString('<p class="total">52,00 euros</p>', $html);
        $this->assertStringContainsString('<p>Envio: 4,95 euros</p>', $this->controller->page(3));
    }

    public function testEveryFormatShowsTheSameTotal(): void
    {
        $this->assertStringContainsString('52,00 euros', $this->controller->page(1));
        $this->assertStringEndsWith('Total: 52,00 euros', $this->controller->email(1));
        $this->assertSame(['id' => 1, 'total' => 52.0], $this->controller->app(1));
    }

    public function testTheAppReceivesANumber(): void
    {
        $this->assertSame(1250.0, $this->controller->app(2)['total']);
    }

    public function testVisitsDoNotChangeAnything(): void
    {
        $this->controller->page(1);
        $this->controller->page(1);

        $this->assertSame(0, $this->points());
    }

    public function testPayingGivesPointsOnlyOnce(): void
    {
        $payOrder = new PayOrder($this->db);

        $payOrder->pay(1);
        $payOrder->pay(1);

        $this->assertSame(10, $this->points());
    }

    public function testUnknownOrder(): void
    {
        $this->expectException(RuntimeException::class);

        $this->controller->page(99);
    }

    private function points(): int
    {
        return $this->db->query('SELECT points FROM customers WHERE id = 1')->fetchColumn();
    }
}
