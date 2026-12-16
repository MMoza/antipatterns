<?php

declare(strict_types=1);

namespace Tests\ErrorHandling;

use AntiPatterns\Common\Database;
use AntiPatterns\ErrorHandling\antipattern\CheckoutProcessor;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Tests que demuestran los problemas de silenciar errores (#27).
 * Todos pasan: checkout() siempre dice que todo ha ido bien.
 */
class CheckoutProcessorTest extends TestCase
{
    private const TODAY = '2026-10-01';

    private PDO $db;
    private Doubles $doubles;
    private CheckoutProcessor $checkout;

    protected function setUp(): void
    {
        Database::reset();
        $this->db = Database::getInstance();
        $this->db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, email TEXT, postal_code TEXT, product_id INTEGER, quantity INTEGER, total REAL, status TEXT)');
        $this->db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, stock INTEGER)');
        $this->db->exec('CREATE TABLE coupons (code TEXT PRIMARY KEY, percent INTEGER, expires_at TEXT)');
        $this->db->exec('CREATE TABLE pending_emails (id INTEGER PRIMARY KEY, email TEXT, text TEXT)');
        $this->db->exec("INSERT INTO products VALUES (1, 'Taza', 5), (2, 'Lampara', 0)");
        $this->db->exec("INSERT INTO coupons VALUES ('HOLA10', 10, '2026-12-31'), ('VERANO20', 20, '2026-08-31')");
        $this->db->exec("INSERT INTO orders VALUES
            (1, 'ana@example.com', '28001', 1, 1, 40.0, 'new'),
            (2, 'ana@example.com', NULL, 1, 1, 40.0, 'new'),
            (3, 'ana@example.com', '28001', 2, 1, 40.0, 'new')");

        $this->doubles = new Doubles();
        $this->checkout = new CheckoutProcessor($this->db, $this->doubles, $this->doubles);
    }

    protected function tearDown(): void
    {
        Database::reset();
    }

    public function testWorksWhenNothingFails(): void
    {
        $result = $this->checkout->checkout(1, 'HOLA10', self::TODAY);

        $this->assertSame(['success' => true, 'total' => 40.95], $result);
        $this->assertSame([40.95], $this->doubles->charges);
        $this->assertSame(4, $this->value('SELECT stock FROM products WHERE id = 1'));
    }

    /** El cliente espera pagar 36.95 y paga 44.95, sin ningun aviso. */
    public function testAnExpiredCouponIsIgnoredWithoutNotice(): void
    {
        $result = $this->checkout->checkout(1, 'VERANO20', self::TODAY);

        $this->assertSame(['success' => true, 'total' => 44.95], $result);
    }

    /** Un TypeError del propio codigo se convierte en un envio gratis. */
    public function testABugBecomesFreeShipping(): void
    {
        $this->assertSame(4.95, $this->checkout->getShippingCost('28001'));
        $this->assertSame(0.0, $this->checkout->getShippingCost(null));
        $this->assertSame(['success' => true, 'total' => 40.0], $this->checkout->checkout(2, null, self::TODAY));
    }

    public function testSellsAProductWithoutStock(): void
    {
        $result = $this->checkout->checkout(3, null, self::TODAY);

        $this->assertTrue($result['success']);
        $this->assertSame([44.95], $this->doubles->charges);
        $this->assertSame(0, $this->value('SELECT stock FROM products WHERE id = 2'));
    }

    public function testARejectedPaymentEndsUpPaid(): void
    {
        $this->doubles->bankRejects = true;

        $result = $this->checkout->checkout(1, null, self::TODAY);

        $this->assertTrue($result['success']);
        $this->assertSame([], $this->doubles->charges);
        $this->assertSame('paid', $this->value('SELECT status FROM orders WHERE id = 1'));
    }

    public function testALostEmailLeavesNoTrace(): void
    {
        $this->doubles->mailFails = true;

        $result = $this->checkout->checkout(1, null, self::TODAY);

        $this->assertTrue($result['success']);
        $this->assertSame([], $this->doubles->emails);
        $this->assertSame(0, $this->value('SELECT COUNT(*) FROM pending_emails'));
    }

    private function value(string $sql): mixed
    {
        return $this->db->query($sql)->fetchColumn();
    }
}
