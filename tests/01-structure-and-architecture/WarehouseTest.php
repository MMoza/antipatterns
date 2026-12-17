<?php

declare(strict_types=1);

namespace Tests\StructureAndArchitecture;

use AntiPatterns\StructureAndArchitecture\antipattern\Warehouse\OrderExport as FixedOrderExport;
use AntiPatterns\StructureAndArchitecture\antipattern\Warehouse\WarehouseClient as FixedWarehouseClient;
use AntiPatterns\StructureAndArchitecture\Sender;
use AntiPatterns\StructureAndArchitecture\solution\Warehouse\OrderExport;
use AntiPatterns\StructureAndArchitecture\solution\Warehouse\Settings;
use AntiPatterns\StructureAndArchitecture\solution\Warehouse\WarehouseClient;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * El mismo trabajo con los datos del servidor escritos en el codigo (#7) y con ajustes.
 */
class WarehouseTest extends TestCase
{
    private Sender $sender;
    private string $folder;

    protected function setUp(): void
    {
        $this->sender = new Sender();
        $this->folder = sys_get_temp_dir() . '/exports-' . uniqid();
        mkdir($this->folder);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob("{$this->folder}/*.csv"));
        rmdir($this->folder);
    }

    public function testTheExportOnlyWorksOnOneServer(): void
    {
        $this->expectExceptionMessage('No existe la carpeta /var/www/shop/exports');

        (new FixedOrderExport($this->database('shop_prod')))->save('2026-03-10');
    }

    public function testTheExportOnlyWorksWithOneDatabaseName(): void
    {
        $this->expectExceptionMessage('no such table: shop_prod.orders');

        (new FixedOrderExport($this->database('shop_test')))->save('2026-03-10');
    }

    public function testATestOrderGoesToTheRealWarehouse(): void
    {
        $client = new FixedWarehouseClient($this->sender);
        $client->sendOrder(1);
        $client->askForStock('A1');

        $this->assertSame(
            ['https://warehouse.example.com/orders', 'https://old-warehouse.example.com/stock'],
            array_column($this->sender->requests, 'url'),
        );
    }

    /** Con los ajustes del portatil, nada sale de el. */
    public function testEverythingWorksOnALaptop(): void
    {
        $settings = Settings::fromEnvironment([
            'DATABASE_DSN' => 'sqlite::memory:',
            'EXPORT_FOLDER' => $this->folder,
            'WAREHOUSE_URL' => 'http://localhost:8080',
            'SHOP_ID' => '2',
        ]);

        $file = (new OrderExport($this->database('shop_test'), $settings->exportFolder))->save('2026-03-10');
        $client = new WarehouseClient($this->sender, $settings->warehouseUrl, $settings->shopId);
        $client->sendOrder(1);
        $client->askForStock('A1');

        $this->assertSame('1;50', file_get_contents($file));
        $this->assertSame([
            ['url' => 'http://localhost:8080/orders', 'data' => ['order' => 1, 'shop' => 2]],
            ['url' => 'http://localhost:8080/stock', 'data' => ['sku' => 'A1', 'shop' => 2]],
        ], $this->sender->requests);
    }

    public function testAMissingSettingIsNamedAtTheStart(): void
    {
        $this->expectExceptionMessage('Falta el ajuste WAREHOUSE_URL');

        Settings::fromEnvironment(['DATABASE_DSN' => 'sqlite::memory:', 'EXPORT_FOLDER' => $this->folder]);
    }

    /** Una base de datos con ese nombre y un pedido de 50 euros. */
    private function database(string $name): PDO
    {
        $db = new PDO('sqlite::memory:', options: [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $db->exec("ATTACH ':memory:' AS $name");
        $db->exec("CREATE TABLE $name.orders (id INTEGER, total REAL, day TEXT)");
        $db->exec("INSERT INTO $name.orders VALUES (1, 50, '2026-03-10')");

        return $db;
    }
}
