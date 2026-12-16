<?php

declare(strict_types=1);

namespace Tests\Performance;

use AntiPatterns\Common\Database;
use AntiPatterns\Performance\NightData;
use PDO;

/** Datos de prueba y pasos comunes a los dos lados. */
trait Night
{
    private PDO $db;

    protected function tearDown(): void
    {
        Database::reset();
    }

    private function createNight(int $orders, int $products = 0): void
    {
        Database::reset();
        $this->db = Database::getInstance();
        NightData::create($this->db, $orders, $products);
    }

    private function invoices(?PDO $db = null): int
    {
        return (int) ($db ?? $this->db)->query('SELECT COUNT(*) FROM invoices')->fetchColumn();
    }

    /** La factura de este pedido no se puede guardar, hasta que se llame a repair(). */
    private function breakInvoice(int $orderId): void
    {
        $this->db->exec("CREATE TRIGGER broken BEFORE INSERT ON invoices
            WHEN NEW.order_id = $orderId BEGIN SELECT RAISE(ABORT, 'Disco lleno'); END");
    }

    private function repair(): void
    {
        $this->db->exec('DROP TRIGGER broken');
    }

    /** @return array{PDO, string} una base de datos en un fichero, para usarla desde otro proceso */
    private function nightOnDisk(int $orders): array
    {
        $path = tempnam(sys_get_temp_dir(), 'night');
        $db = new PDO("sqlite:$path");
        NightData::create($db, $orders);

        return [$db, $path];
    }
}
