<?php

declare(strict_types=1);

namespace Tests\Security;

use AntiPatterns\Common\Database;
use AntiPatterns\Security\solution\CustomerRepository;
use AntiPatterns\Security\solution\OrderRepository;
use AntiPatterns\Security\solution\ProductRepository;
use AntiPatterns\Security\solution\ProductSort;
use PDO;
use PHPUnit\Framework\TestCase;
use TypeError;

/**
 * Los mismos textos que en StoreQueriesTest, ahora sin efecto.
 */
class RepositoriesTest extends TestCase
{
    private PDO $db;
    private ProductRepository $products;
    private CustomerRepository $customers;
    private OrderRepository $orders;

    protected function setUp(): void
    {
        Database::reset();
        $this->db = Database::getInstance();
        $this->db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, price REAL)');
        $this->db->exec('CREATE TABLE customers (id INTEGER PRIMARY KEY, name TEXT, email TEXT, phone TEXT, password TEXT, is_admin INTEGER DEFAULT 0)');
        $this->db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, customer_id INTEGER, total REAL)');
        $this->db->exec("INSERT INTO products VALUES (1, 'Taza', 9.5), (2, 'Camiseta', 19.99), (3, 'Aceite d''oliva', 12.0)");
        $insert = $this->db->prepare('INSERT INTO customers VALUES (?, ?, ?, ?, ?, ?)');
        $insert->execute([1, 'Ana', 'ana@example.com', '600000001', password_hash('clave-ana', PASSWORD_DEFAULT), 0]);
        $insert->execute([2, 'Luis', 'luis@example.com', '600000002', password_hash('clave-luis', PASSWORD_DEFAULT), 1]);
        $this->db->exec('INSERT INTO orders VALUES (7, 1, 59.98), (12, 2, 25.0)');

        $this->products = new ProductRepository($this->db);
        $this->customers = new CustomerRepository($this->db);
        $this->orders = new OrderRepository($this->db);
    }

    protected function tearDown(): void
    {
        Database::reset();
    }

    public function testSearchAcceptsQuotes(): void
    {
        $this->assertSame(["Aceite d'oliva"], array_column($this->products->search("d'oliva"), 'name'));
    }

    public function testSearchOnlyReturnsProducts(): void
    {
        $this->assertSame([], $this->products->search("nada' UNION SELECT id, email, phone FROM customers --"));
    }

    public function testLoginNeedsThePassword(): void
    {
        $this->assertSame(
            ['id' => 1, 'name' => 'Ana', 'is_admin' => 0],
            $this->customers->login('ana@example.com', 'clave-ana'),
        );
        $this->assertNull($this->customers->login('ana@example.com', 'otra'));
        $this->assertNull($this->customers->login("luis@example.com' --", 'no la se'));
    }

    public function testCustomersOnlySeeTheirOrders(): void
    {
        $this->assertSame(7, $this->orders->find(1, 7)['id']);
        $this->assertNull($this->orders->find(1, 12));
    }

    public function testAnOrderNumberCannotBeText(): void
    {
        $this->expectException(TypeError::class);

        $this->orders->find(1, '0 OR id = 12');
    }

    public function testSortsByAClosedList(): void
    {
        $ids = fn(string $sort): array => array_column($this->products->list(ProductSort::fromRequest($sort)), 'id');

        $this->assertSame([3, 2, 1], $ids('name'));
        $this->assertSame([1, 3, 2], $ids('price'));
        $this->assertSame([3, 2, 1], $ids('newest'));
        $this->assertSame(ProductSort::Name, ProductSort::fromRequest('(SELECT is_admin FROM customers)'));
    }

    public function testAPhoneIsOnlyAPhone(): void
    {
        $text = "600000001', is_admin = '1";

        $this->customers->updatePhone(1, $text);

        $customer = $this->db->query('SELECT phone, is_admin FROM customers WHERE id = 1')->fetch();
        $this->assertSame(['phone' => $text, 'is_admin' => 0], $customer);
    }
}
