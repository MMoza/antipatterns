<?php

declare(strict_types=1);

namespace Tests\DatabaseDesign;

use AntiPatterns\Common\Database;
use AntiPatterns\Common\QueryCounter;
use AntiPatterns\DatabaseDesign\antipattern\OrderList as OldOrderList;
use AntiPatterns\DatabaseDesign\solution\OrderLineRepository;
use AntiPatterns\DatabaseDesign\solution\OrderList;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

/**
 * Tests de la solucion: el mismo resultado con un numero fijo de consultas.
 */
class OrderListSolutionTest extends TestCase
{
    use StoreWithOrders;

    protected function tearDown(): void
    {
        Database::reset();
    }

    public function testReturnsTheSameAsBefore(): void
    {
        $db = $this->createStore(20);
        $before = new OldOrderList($db);
        $after = $this->orderList($db);

        $this->assertSame($before->recent(20), $after->recent(20));
        $this->assertSame($before->unpaid(), $after->unpaid());
    }

    public function testAlwaysNeedsTwoQueries(): void
    {
        foreach ([20, 100] as $orders) {
            $db = $this->createStore($orders);
            $counter = new QueryCounter($db);

            $this->assertCount($orders, $this->orderList($db)->recent($orders));
            $this->assertSame(2, $counter->count());
        }
    }

    public function testAnEmptyStoreNeedsNoSecondQuery(): void
    {
        $db = $this->createStore(0);
        $counter = new QueryCounter($db);

        $this->assertSame([], $this->orderList($db)->recent(20));
        $this->assertSame(1, $counter->count());
    }

    public function testAnOrderWithoutLinesIsStillListed(): void
    {
        $db = $this->createStore(1);
        $db->exec('DELETE FROM order_lines');

        $this->assertSame([['id' => 1, 'customer' => 'Ana', 'lines' => []]], $this->orderList($db)->recent(20));
    }

    public function testFiltersUnpaidOrdersInOneQuery(): void
    {
        $db = $this->createStore(20);
        $counter = new QueryCounter($db);

        $this->assertCount(10, $this->orderList($db)->unpaid());
        $this->assertSame(1, $counter->count());
    }

    public function testSavesAllLinesInOneInsert(): void
    {
        $db = $this->createStore(0);
        $counter = new QueryCounter($db);

        (new OrderLineRepository($db))->saveAll(1, $this->newLines());

        $this->assertSame(1, $counter->count());
        $this->assertSame(5, $this->countLines($db, 1));
    }

    public function testAFailureSavesNothing(): void
    {
        $db = $this->createStore(0);

        try {
            (new OrderLineRepository($db))->saveAll(1, $this->newLines(broken: true));
            $this->fail('La tercera linea no es valida');
        } catch (PDOException) {
            $this->assertSame(0, $this->countLines($db, 1));
        }
    }

    public function testSavingNoLinesDoesNothing(): void
    {
        $db = $this->createStore(0);
        $counter = new QueryCounter($db);

        (new OrderLineRepository($db))->saveAll(1, []);

        $this->assertSame(0, $counter->count());
    }

    private function orderList(PDO $db): OrderList
    {
        return new OrderList($db, new OrderLineRepository($db));
    }
}
