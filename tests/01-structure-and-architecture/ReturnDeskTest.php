<?php

declare(strict_types=1);

namespace Tests\StructureAndArchitecture;

use AntiPatterns\Common\Database;
use AntiPatterns\StructureAndArchitecture\antipattern\ReturnDesk as LongReturnDesk;
use AntiPatterns\StructureAndArchitecture\Outbox;
use AntiPatterns\StructureAndArchitecture\solution\Returns\ReturnDesk;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * La misma devolucion, con el metodo largo (#2) y con el metodo en pasos.
 */
class ReturnDeskTest extends TestCase
{
    private PDO $db;
    private Outbox $outbox;

    protected function setUp(): void
    {
        Database::reset();
        $this->db = Database::getInstance();
        $this->outbox = new Outbox();
        $this->db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, stock INTEGER)');
        $this->db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, product_id INTEGER, price REAL, quantity INTEGER, home_pickup INTEGER, delivered_at TEXT, status TEXT)');
        $this->db->exec('CREATE TABLE refunds (order_id INTEGER, amount REAL)');
        $this->db->exec('INSERT INTO products VALUES (1, 10)');
        $this->db->exec("INSERT INTO orders VALUES (1, 1, 45, 2, 1, '2026-03-01', 'delivered')");
    }

    protected function tearDown(): void
    {
        Database::reset();
    }

    public function testTheLongMethodPromisesMoreThanItPays(): void
    {
        (new LongReturnDesk($this->db, $this->outbox))->process(1, false, '2026-03-10');

        $this->assertSame(['Te devolvemos 90 euros'], $this->outbox->messages);
        $this->assertSame([84.0], $this->refunds());
    }

    public function testTheLongMethodAddsStockForARejectedReturn(): void
    {
        (new LongReturnDesk($this->db, $this->outbox))->process(1, false, '2026-04-10');

        $this->assertSame(['El plazo de 30 dias ha terminado'], $this->outbox->messages);
        $this->assertSame([], $this->refunds());
        $this->assertSame(12, $this->stock(), 'Habia 10 y no ha vuelto ninguno');
    }

    public function testTheMessageAndTheRefundAgree(): void
    {
        (new ReturnDesk($this->db, $this->outbox))->process(1, false, '2026-03-10');

        $this->assertSame(['Te devolvemos 84 euros'], $this->outbox->messages);
        $this->assertSame([84.0], $this->refunds());
        $this->assertSame(12, $this->stock());
    }

    public function testARejectedReturnChangesNothing(): void
    {
        (new ReturnDesk($this->db, $this->outbox))->process(1, false, '2026-04-10');

        $this->assertSame(['El plazo de 30 dias ha terminado'], $this->outbox->messages);
        $this->assertSame([], $this->refunds());
        $this->assertSame(10, $this->stock());
    }

    public function testADamagedProductDoesNotGoBackToTheShelf(): void
    {
        (new ReturnDesk($this->db, $this->outbox))->process(1, true, '2026-03-10');

        $this->assertSame([66.0], $this->refunds());
        $this->assertSame(10, $this->stock());
    }

    /** Si falla al guardar, no se queda nada a medias. */
    public function testAFailureLeavesEverythingAsItWas(): void
    {
        $this->db->exec('DROP TABLE refunds');

        try {
            (new ReturnDesk($this->db, $this->outbox))->process(1, false, '2026-03-10');
            $this->fail('Tenia que fallar');
        } catch (\PDOException) {
            $this->assertSame(10, $this->stock());
            $this->assertSame([], $this->outbox->messages);
        }
    }

    /** Lo que ya estaba bien sigue igual en los dos. */
    #[DataProvider('bothDesks')]
    public function testTheRestStaysTheSame(string $desk): void
    {
        $desk = new $desk($this->db, $this->outbox);

        $this->assertSame('No existe ese pedido', $desk->process(99, false, '2026-03-10'));
        $this->assertSame([], $this->outbox->messages);

        // El dia 30 todavia entra
        $desk->process(1, false, '2026-03-31');
        $this->assertSame([84.0], $this->refunds());
        $this->assertSame('Este pedido ya se devolvio', $desk->process(1, false, '2026-03-31'));
        $this->assertSame([84.0], $this->refunds());
    }

    public static function bothDesks(): array
    {
        return ['metodo largo' => [LongReturnDesk::class], 'en pasos' => [ReturnDesk::class]];
    }

    private function stock(): int
    {
        return (int) $this->db->query('SELECT stock FROM products WHERE id = 1')->fetchColumn();
    }

    /** @return list<float> */
    private function refunds(): array
    {
        return $this->db->query('SELECT amount FROM refunds')->fetchAll(PDO::FETCH_COLUMN);
    }
}
