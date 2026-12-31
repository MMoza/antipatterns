<?php

declare(strict_types=1);

namespace Tests\Architecture;

use AntiPatterns\Architecture\data\repository\CancelOrder;
use AntiPatterns\Architecture\data\repository\InMemoryOrderRepository;
use AntiPatterns\Architecture\data\repository\Order;
use AntiPatterns\Architecture\data\repository\OrderNotFound;
use AntiPatterns\Architecture\data\repository\OrderRepository;
use AntiPatterns\Architecture\data\repository\SqliteOrderRepository;
use AntiPatterns\Common\Database;
use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Los pedidos detras de un repositorio: el negocio no sabe donde se guardan.
 */
class RepositoryPatternTest extends TestCase
{
    private const FOLDER = __DIR__ . '/../../src/architecture/data/repository';

    protected function tearDown(): void
    {
        Database::reset();
    }

    /** @return array<string, array{callable(): OrderRepository}> */
    public static function repositories(): array
    {
        return [
            'SQLite' => [static function (): OrderRepository {
                Database::reset();
                $db = Database::getInstance();
                $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, customer TEXT, total REAL, status TEXT)');

                return new SqliteOrderRepository($db);
            }],
            'memoria' => [static fn (): OrderRepository => new InMemoryOrderRepository()],
        ];
    }

    /** @param callable(): OrderRepository $create */
    #[DataProvider('repositories')]
    public function testBothRepositoriesKeepTheSameContract(callable $create): void
    {
        $orders = $create();
        $orders->save(new Order(2, 'ana', 50.0));
        $orders->save(new Order(1, 'ana', 120.0));
        $orders->save(new Order(3, 'luis', 30.0));

        $this->assertSame(120.0, $orders->get(1)->total);
        $this->assertSame([1, 2], array_map(fn (Order $order) => $order->id, $orders->pendingFor('ana')));

        $this->expectException(OrderNotFound::class);
        $orders->get(9);
    }

    /** @param callable(): OrderRepository $create */
    #[DataProvider('repositories')]
    public function testCancellingWorksTheSameWithEitherRepository(callable $create): void
    {
        $orders = $create();
        $orders->save(new Order(1, 'ana', 120.0));

        (new CancelOrder($orders))(1);

        $this->assertSame('cancelled', $orders->get(1)->status());
        $this->assertSame([], $orders->pendingFor('ana'));
    }

    public function testTheRuleLivesInTheOrderNotInTheDatabase(): void
    {
        $orders = new InMemoryOrderRepository();
        $orders->save(new Order(1, 'ana', 120.0, 'shipped'));

        $this->expectException(DomainException::class);
        (new CancelOrder($orders))(1);
    }

    public function testOnlyTheSqliteRepositoryKnowsTheDatabase(): void
    {
        foreach (['Order', 'OrderRepository', 'CancelOrder', 'InMemoryOrderRepository'] as $class) {
            $this->assertDoesNotMatchRegularExpression(
                '/\b(SELECT|INSERT|UPDATE|PDO)\b/',
                (string) file_get_contents(self::FOLDER . "/{$class}.php"),
                $class,
            );
        }
    }
}
