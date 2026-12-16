<?php

declare(strict_types=1);

namespace Tests\Performance;

use AntiPatterns\Performance\antipattern\NightlyJob;
use AntiPatterns\Performance\Memory;
use AntiPatterns\Performance\NightData;
use PDOException;
use PHPUnit\Framework\TestCase;

/**
 * Tests que demuestran los problemas de cargarlo todo en memoria (#87).
 */
class NightlyJobTest extends TestCase
{
    use Night;

    /** Con pocos datos funciona, y por eso el fallo no se ve al probar. */
    public function testItWorksWithFewOrders(): void
    {
        $this->createNight(20);

        $this->assertSame(20, (new NightlyJob($this->db))->createInvoices());
        $this->assertSame(20, $this->invoices());
    }

    public function testTenTimesMoreOrdersNeedTenTimesMoreMemory(): void
    {
        $this->createNight(1_000);
        $small = Memory::peak(fn() => (new NightlyJob($this->db))->createInvoices());
        $this->createNight(10_000);
        $big = Memory::peak(fn() => (new NightlyJob($this->db))->createInvoices());

        $this->assertGreaterThan(8, $big / $small);
    }

    public function testItRunsOutOfMemoryAndSavesNothing(): void
    {
        [$db, $path] = $this->nightOnDisk(20_000);

        $output = Memory::createInvoicesWithLimit(NightlyJob::class, $path, '16M');

        $this->assertStringContainsString('Allowed memory size', $output);
        $this->assertSame(0, $this->invoices($db));
        unlink($path);
    }

    public function testOneFailureLosesAllTheWork(): void
    {
        $this->createNight(1_500);
        $this->breakInvoice(1_200);

        try {
            (new NightlyJob($this->db))->createInvoices();
            $this->fail('La factura 1200 no se puede guardar');
        } catch (PDOException) {
            $this->db->rollBack();
            $this->assertSame(0, $this->invoices());
        }
    }

    public function testTheWholeFileIsInMemory(): void
    {
        $this->createNight(1, 10_000);
        $path = NightData::priceFile(10_000);

        $peak = Memory::peak(fn() => (new NightlyJob($this->db))->importPrices($path));

        $this->assertGreaterThan(filesize($path) / 1024 / 1024, $peak);
        unlink($path);
    }
}
