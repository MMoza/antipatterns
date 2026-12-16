<?php

declare(strict_types=1);

namespace Tests\ErrorHandling;

use AntiPatterns\Common\Database;
use AntiPatterns\ErrorHandling\Contracts\MailerUnavailable;
use AntiPatterns\ErrorHandling\Contracts\PaymentRejected;
use AntiPatterns\ErrorHandling\solution\CheckoutController;
use AntiPatterns\ErrorHandling\solution\CheckoutService;
use AntiPatterns\ErrorHandling\solution\ConfirmationSender;
use AntiPatterns\ErrorHandling\solution\CouponService;
use AntiPatterns\ErrorHandling\solution\Exceptions\PaymentFailed;
use AntiPatterns\ErrorHandling\solution\Inventory;
use AntiPatterns\ErrorHandling\solution\ShippingCalculator;
use PDO;
use PHPUnit\Framework\TestCase;
use TypeError;

/**
 * Los mismos fallos que en CheckoutProcessorTest, ahora a la vista.
 */
class CheckoutControllerTest extends TestCase
{
    private const TODAY = '2026-10-01';

    private PDO $db;
    private Doubles $doubles;
    private CheckoutService $service;
    private CheckoutController $controller;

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
        $this->service = new CheckoutService(
            $this->db,
            new CouponService($this->db),
            new ShippingCalculator(),
            new Inventory($this->db),
            $this->doubles,
            new ConfirmationSender($this->db, $this->doubles, $this->doubles),
        );
        $this->controller = new CheckoutController($this->service, $this->doubles);
    }

    protected function tearDown(): void
    {
        Database::reset();
    }

    public function testConfirmsTheOrder(): void
    {
        $response = $this->controller->pay(1, 'HOLA10', self::TODAY);

        $this->assertSame(['status' => 200, 'message' => 'Pedido confirmado: 40.95 euros'], $response);
        $this->assertSame([40.95], $this->doubles->charges);
        $this->assertSame('paid', $this->value('SELECT status FROM orders WHERE id = 1'));
        $this->assertSame(4, $this->value('SELECT stock FROM products WHERE id = 1'));
        $this->assertCount(1, $this->doubles->emails);
    }

    public function testTellsTheCustomerAboutTheCoupon(): void
    {
        $response = $this->controller->pay(1, 'VERANO20', self::TODAY);

        $this->assertSame(['status' => 422, 'message' => 'El cupon VERANO20 no existe o ha caducado'], $response);
        $this->assertSame([], $this->doubles->charges);
        $this->assertSame([], $this->doubles->errors);
    }

    public function testDoesNotChargeWithoutStock(): void
    {
        $response = $this->controller->pay(3, null, self::TODAY);

        $this->assertSame(['status' => 422, 'message' => 'No quedan unidades de este producto'], $response);
        $this->assertSame([], $this->doubles->charges);
        $this->assertSame('new', $this->value('SELECT status FROM orders WHERE id = 3'));
    }

    public function testARejectedPaymentReturnsTheStock(): void
    {
        $this->doubles->bankRejects = true;

        $response = $this->controller->pay(1, null, self::TODAY);

        $this->assertSame(422, $response['status']);
        $this->assertSame('new', $this->value('SELECT status FROM orders WHERE id = 1'));
        $this->assertSame(5, $this->value('SELECT stock FROM products WHERE id = 1'));
        $this->assertSame([], $this->doubles->emails);
    }

    public function testKeepsTheOriginalError(): void
    {
        $this->doubles->bankRejects = true;

        try {
            $this->service->checkout(1, null, self::TODAY);
            $this->fail('Se esperaba un error');
        } catch (PaymentFailed $error) {
            $this->assertInstanceOf(PaymentRejected::class, $error->getPrevious());
        }
    }

    public function testALostEmailIsLoggedAndKept(): void
    {
        $this->doubles->mailFails = true;

        $response = $this->controller->pay(1, null, self::TODAY);

        $this->assertSame(200, $response['status']);
        $this->assertInstanceOf(MailerUnavailable::class, $this->doubles->errors[0]);
        $this->assertSame('ana@example.com', $this->value('SELECT email FROM pending_emails'));
    }

    public function testABugIsLoggedAndItsDetailsStayInside(): void
    {
        $response = $this->controller->pay(2, null, self::TODAY);

        $this->assertSame(['status' => 500, 'message' => 'No hemos podido terminar la compra'], $response);
        $this->assertInstanceOf(TypeError::class, $this->doubles->errors[0]);
        $this->assertSame([], $this->doubles->charges);
    }

    private function value(string $sql): mixed
    {
        return $this->db->query($sql)->fetchColumn();
    }
}
