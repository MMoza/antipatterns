<?php

declare(strict_types=1);

namespace Tests\DatabaseDesign;

use AntiPatterns\Common\Database;
use AntiPatterns\Common\QueryCounter;
use AntiPatterns\DatabaseDesign\antipattern\OrderList;
use PDOException;
use PHPUnit\Framework\TestCase;

/**
 * Tests que demuestran los problemas de consultar dentro de un bucle (#45).
 */
class OrderListTest extends TestCase
{
    use StoreWithOrders;

    protected function tearDown(): void
    {
        Database::reset();
    }

    public function testShowsTheLastOrdersFirst(): void
    {
        $orders = (new OrderList($this->createStore(20)))->recent(2);

        $this->assertSame([20, 19], array_column($orders, 'id'));
        $this->assertSame('Juan', $orders[0]['customer']);
        $this->assertCount(3, $orders[0]['lines']);
        $this->assertSame(['product' => 'Sofa', 'quantity' => 1], $orders[0]['lines'][0]);
    }

    /** 1 de la lista + 20 de clientes + 20 de lineas + 60 de productos. */
    public function testTwentyOrdersNeed101Queries(): void
    {
        $db = $this->createStore(20);
        $counter = new QueryCounter($db);

        (new OrderList($db))->recent(20);

        $this->assertSame(20, $counter->count('FROM customers'));
        $this->assertSame(20, $counter->count('FROM order_lines'));
        $this->assertSame(101, $counter->count());
    }

    public function testQueriesGrowWithTheList(): void
    {
        $db = $this->createStore(100);
        $counter = new QueryCounter($db);

        (new OrderList($db))->recent(100);

        $this->assertSame(501, $counter->count());
    }

    /** Solo hay cinco productos, pero se preguntan 60 veces. */
    public function testAsksForTheSameProductsAgain(): void
    {
        $db = $this->createStore(20);
        $counter = new QueryCounter($db);

        (new OrderList($db))->recent(20);

        $this->assertSame(60, $counter->count('FROM products'));
        $this->assertSame(5, $db->query('SELECT COUNT(*) FROM products')->fetchColumn());
    }

    public function testTheFilterHidesOneQueryPerOrder(): void
    {
        $db = $this->createStore(20);
        $counter = new QueryCounter($db);

        $this->assertSame(range(1, 19, 2), (new OrderList($db))->unpaid());
        $this->assertSame(21, $counter->count());
    }

    public function testSavesLinesOneByOne(): void
    {
        $db = $this->createStore(0);
        $counter = new QueryCounter($db);

        (new OrderList($db))->saveLines(1, $this->newLines());

        $this->assertSame(5, $counter->count('INSERT'));
    }

    /** Falla la tercera linea y el pedido se queda con las dos primeras. */
    public function testAFailureLeavesHalfAnOrder(): void
    {
        $db = $this->createStore(0);

        try {
            (new OrderList($db))->saveLines(1, $this->newLines(broken: true));
            $this->fail('La tercera linea no es valida');
        } catch (PDOException) {
            $this->assertSame(2, $this->countLines($db, 1));
        }
    }
}
