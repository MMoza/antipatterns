<?php

declare(strict_types=1);

namespace Tests\Security;

use AntiPatterns\Common\Database;
use AntiPatterns\Security\antipattern\StoreQueries;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

/**
 * Tests que demuestran los problemas de pegar datos en la consulta (#24).
 * Todos pasan: el codigo funciona, pero cualquiera puede cambiar la consulta.
 */
class StoreQueriesTest extends TestCase
{
    private PDO $db;
    private StoreQueries $store;

    protected function setUp(): void
    {
        Database::reset();
        $this->db = Database::getInstance();
        $this->db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, price REAL)');
        $this->db->exec('CREATE TABLE customers (id INTEGER PRIMARY KEY, name TEXT, email TEXT, phone TEXT, password TEXT, is_admin INTEGER DEFAULT 0)');
        $this->db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, customer_id INTEGER, total REAL)');
        $this->db->exec("INSERT INTO products VALUES (1, 'Taza', 9.5), (2, 'Camiseta', 19.99), (3, 'Aceite d''oliva', 12.0)");
        $this->db->exec("INSERT INTO customers VALUES
            (1, 'Ana', 'ana@example.com', '600000001', '" . md5('clave-ana') . "', 0),
            (2, 'Luis', 'luis@example.com', '600000002', '" . md5('clave-luis') . "', 1)");
        $this->db->exec('INSERT INTO orders VALUES (7, 1, 59.98), (12, 2, 25.0)');

        $this->store = new StoreQueries($this->db);
    }

    protected function tearDown(): void
    {
        Database::reset();
    }

    public function testWorksWithExpectedData(): void
    {
        $this->assertSame(['Taza'], array_column($this->store->searchProducts('Taza'), 'name'));
        $this->assertSame('Ana', $this->store->login('ana@example.com', 'clave-ana')['name']);
        $this->assertNull($this->store->login('ana@example.com', 'otra'));
        $this->assertSame(7, $this->store->getOrder(1, '7')['id']);
        $this->assertNull($this->store->getOrder(1, '12'));
        $this->assertSame([1, 3, 2], array_column($this->store->listProducts('price'), 'id'));
    }

    /** No hace falta mala intencion: basta un producto con apostrofo. */
    public function testAQuoteBreaksTheSearch(): void
    {
        $this->expectException(PDOException::class);

        $this->store->searchProducts("d'oliva");
    }

    public function testTheSearchCanShowCustomerEmails(): void
    {
        $rows = $this->store->searchProducts("nada' UNION SELECT id, email, phone FROM customers --");

        $this->assertSame(['ana@example.com', 'luis@example.com'], array_column($rows, 'name'));
    }

    public function testLoginWithoutThePassword(): void
    {
        $customer = $this->store->login("luis@example.com' --", 'no la se');

        $this->assertSame('Luis', $customer['name']);
        $this->assertSame(1, $customer['is_admin']);
    }

    /** Ana pide un pedido y recibe el de Luis. No hay ninguna comilla que escapar. */
    public function testAddslashesDoesNotProtectANumber(): void
    {
        $order = $this->store->getOrder(1, '0 OR id = 12');

        $this->assertSame(12, $order['id']);
        $this->assertSame(2, $order['customer_id']);
    }

    /** El orden de la lista responde si un cliente es administrador. */
    public function testTheSortOrderRevealsOtherTables(): void
    {
        $sort = fn(int $id): string => "(SELECT is_admin * -2 + 1 FROM customers WHERE id = $id) * price";

        $this->assertSame([1, 3, 2], array_column($this->store->listProducts($sort(1)), 'id'));
        $this->assertSame([2, 3, 1], array_column($this->store->listProducts($sort(2)), 'id'));
    }

    public function testAPhoneCanMakeACustomerAdmin(): void
    {
        $this->store->updatePhone(1, "600000001', is_admin = '1");

        $isAdmin = $this->db->query('SELECT is_admin FROM customers WHERE id = 1')->fetchColumn();
        $this->assertSame(1, $isAdmin);
    }
}
