<?php

declare(strict_types=1);

namespace Tests\Architecture;

use AntiPatterns\Architecture\application\layered\business\OrderRejected;
use AntiPatterns\Architecture\application\layered\business\OrderService;
use AntiPatterns\Architecture\application\layered\data\OrderTable;
use AntiPatterns\Architecture\application\layered\data\ProductTable;
use AntiPatterns\Architecture\application\layered\presentation\OrderController;
use AntiPatterns\Common\Database;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Un pedido que pasa por tres capas, cada una con su tarea.
 */
class LayeredArchitectureTest extends TestCase
{
    private const LAYERS = __DIR__ . '/../../src/architecture/application/layered';

    private PDO $db;

    private OrderService $service;

    protected function setUp(): void
    {
        Database::reset();
        $this->db = Database::getInstance();
        $this->db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, price REAL, stock INTEGER)');
        $this->db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, product_id INTEGER, quantity INTEGER, total REAL)');
        $this->db->exec("INSERT INTO products (id, name, price, stock) VALUES (1, 'Mesa', 100, 3)");

        $this->service = new OrderService(new ProductTable($this->db), new OrderTable($this->db));
    }

    protected function tearDown(): void
    {
        Database::reset();
    }

    public function testAnOrderGoesThroughTheThreeLayers(): void
    {
        $response = (new OrderController($this->service))->store(['product' => '1', 'quantity' => '2']);

        $this->assertSame(['status' => 201, 'body' => ['order' => 1, 'total' => 242.0]], $response);
        $this->assertSame(1, (int) $this->db->query('SELECT stock FROM products WHERE id = 1')->fetchColumn());
    }

    public function testTheBusinessRulesWorkWithoutTheWeb(): void
    {
        try {
            $this->service->place(1, 5);
            $this->fail('Sin stock no hay pedido');
        } catch (OrderRejected $rejected) {
            $this->assertSame('No hay stock suficiente', $rejected->getMessage());
        }

        $this->assertSame(0, (int) $this->db->query('SELECT COUNT(*) FROM orders')->fetchColumn());
    }

    public function testThePresentationTurnsARejectionIntoAnAnswer(): void
    {
        $response = (new OrderController($this->service))->store(['product' => '9', 'quantity' => '1']);

        $this->assertSame(['status' => 422, 'body' => ['error' => 'El producto no existe']], $response);
    }

    public function testEachLayerOnlyUsesTheOneBelow(): void
    {
        $this->assertLayerDoesNotUse('presentation', ['\\data\\']);
        $this->assertLayerDoesNotUse('business', ['\\presentation\\']);
        $this->assertLayerDoesNotUse('data', ['\\business\\', '\\presentation\\']);
    }

    public function testOnlyTheDataLayerKnowsTheDatabase(): void
    {
        foreach (['presentation', 'business'] as $layer) {
            foreach ($this->sources($layer) as $file => $code) {
                $this->assertDoesNotMatchRegularExpression('/\b(SELECT|INSERT|UPDATE|PDO)\b/', $code, $file);
            }
        }
    }

    /** @param list<string> $forbidden */
    private function assertLayerDoesNotUse(string $layer, array $forbidden): void
    {
        foreach ($this->sources($layer) as $file => $code) {
            foreach ($forbidden as $namespace) {
                $this->assertStringNotContainsString('layered' . $namespace, $code, $file);
            }
        }
    }

    /** @return array<string, string> */
    private function sources(string $layer): array
    {
        $files = glob(self::LAYERS . "/{$layer}/*.php") ?: [];
        $this->assertNotEmpty($files, $layer);

        return array_combine(array_map('basename', $files), array_map('file_get_contents', $files));
    }
}
