<?php

declare(strict_types=1);

namespace Tests\Performance;

use AntiPatterns\Performance\antipattern\NightlyJob as OldNightlyJob;
use AntiPatterns\Performance\Memory;
use AntiPatterns\Performance\NightData;
use AntiPatterns\Performance\solution\NightlyJob;
use PDOException;
use PHPUnit\Framework\TestCase;

/**
 * Tests de la solucion: el mismo trabajo, por grupos.
 */
class NightlyJobSolutionTest extends TestCase
{
    use Night;

    public function testItCreatesTheSameInvoices(): void
    {
        $this->createNight(1_200);
        $this->assertSame(1_200, (new OldNightlyJob($this->db))->createInvoices());
        $expected = $this->db->query('SELECT * FROM invoices ORDER BY order_id')->fetchAll();

        $this->createNight(1_200);
        $this->assertSame(1_200, (new NightlyJob($this->db))->createInvoices());

        $this->assertSame($expected, $this->db->query('SELECT * FROM invoices ORDER BY order_id')->fetchAll());
    }

    public function testMoreOrdersNeedTheSameMemory(): void
    {
        $this->createNight(1_000);
        $small = Memory::peak(fn() => (new NightlyJob($this->db))->createInvoices());
        $this->createNight(10_000);
        $big = Memory::peak(fn() => (new NightlyJob($this->db))->createInvoices());

        $this->assertEqualsWithDelta($small, $big, 0.2);
    }

    public function testItFinishesWithTheSameLimit(): void
    {
        [$db, $path] = $this->nightOnDisk(20_000);

        $this->assertSame('20000', Memory::createInvoicesWithLimit(NightlyJob::class, $path, '16M'));
        $this->assertSame(20_000, $this->invoices($db));
        unlink($path);
    }

    public function testAfterAFailureItContinuesWhereItStopped(): void
    {
        $this->createNight(1_500);
        $this->breakInvoice(1_200);
        $job = new NightlyJob($this->db);

        try {
            $job->createInvoices();
            $this->fail('La factura 1200 no se puede guardar');
        } catch (PDOException) {
            // Los dos primeros grupos estan a salvo
            $this->assertSame(1_000, $this->invoices());
        }

        $this->repair();
        $this->assertSame(500, $job->createInvoices());
        $this->assertSame(1_500, $this->invoices());
    }

    /** Al facturar, la lista de pendientes se acorta y OFFSET se salta pedidos. */
    public function testWithOffsetHalfOfTheOrdersWouldBeSkipped(): void
    {
        $this->createNight(1_000);

        for ($offset = 0; ; $offset += 500) {
            $ids = $this->db
                ->query("SELECT id FROM orders WHERE invoiced = 0 ORDER BY id LIMIT 500 OFFSET $offset")
                ->fetchAll(\PDO::FETCH_COLUMN);
            if ($ids === []) {
                break;
            }
            $this->db->exec('UPDATE orders SET invoiced = 1 WHERE id IN (' . implode(',', $ids) . ')');
        }

        $this->assertSame(500, $this->db->query('SELECT COUNT(*) FROM orders WHERE invoiced = 0')->fetchColumn());
    }

    public function testTheFileIsReadLineByLine(): void
    {
        $this->createNight(1, 10_000);
        $path = NightData::priceFile(10_000);
        $read = 0;

        $peak = Memory::peak(function () use ($path, &$read): void {
            $read = (new NightlyJob($this->db))->importPrices($path);
        });

        $this->assertSame(10_000, $read);
        $this->assertLessThan(0.1, $peak);
        $this->assertSame(10_000, $this->db->query('SELECT COUNT(*) FROM products WHERE price = 12.5')->fetchColumn());
        unlink($path);
    }
}
