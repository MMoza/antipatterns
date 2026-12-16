<?php

declare(strict_types=1);

namespace Tests\HomemadeFramework;

use AntiPatterns\Common\Database;
use AntiPatterns\HomemadeFramework\antipattern\App;
use AntiPatterns\HomemadeFramework\antipattern\OrderModule;
use AntiPatterns\HomemadeFramework\OrderNotFound;
use AntiPatterns\HomemadeFramework\OrdersTable;
use AntiPatterns\HomemadeFramework\solution\Access;
use AntiPatterns\HomemadeFramework\solution\FrontDoor;
use AntiPatterns\HomemadeFramework\solution\NewApp;
use AntiPatterns\HomemadeFramework\solution\OrderController;
use AntiPatterns\HomemadeFramework\solution\Orders;
use AntiPatterns\HomemadeFramework\solution\Response;
use AntiPatterns\HomemadeFramework\solution\Route;
use AntiPatterns\HomemadeFramework\solution\Routes;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests de la solucion: lo nuevo y lo antiguo funcionan a la vez.
 */
class FrontDoorTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        Database::reset();
        $this->db = Database::getInstance();
        OrdersTable::create($this->db);
    }

    protected function tearDown(): void
    {
        App::$user = null;
        App::$params = [];
        Database::reset();
    }

    /** Para probar los pedidos basta con una base de datos: sin framework ni usuario global. */
    public function testOrdersWorkWithoutAnyFramework(): void
    {
        $orders = new Orders($this->db);

        $orders->cancel(1, customerId: 1);

        $this->assertSame('cancelled', $orders->find(1, customerId: 1)['status']);
        $this->assertSame([1, 3], array_column($orders->ofCustomer(1), 'id'));
    }

    public function testCancellingAnotherCustomersOrderFails(): void
    {
        $this->expectException(OrderNotFound::class);

        (new Orders($this->db))->cancel(2, customerId: 1);
    }

    #[DataProvider('migratedActions')]
    public function testEveryMigratedActionNeedsACustomer(string $action): void
    {
        $this->assertSame(401, $this->ask($action, ['order_id' => 1], null)->status);
    }

    public static function migratedActions(): array
    {
        return [['_orders'], ['order.show'], ['order_cancel']];
    }

    #[DataProvider('oldNames')]
    public function testTheOldNamesStillWork(string $name): void
    {
        $response = $this->ask('order_cancel', [$name => '1'], 1);

        $this->assertSame(200, $response->status);
        $this->assertSame('cancelled', OrdersTable::status($this->db, 1));
    }

    public static function oldNames(): array
    {
        return [['order_id'], ['id'], ['pedido']];
    }

    public function testMistakesHaveAnError(): void
    {
        $this->assertSame(404, $this->ask('order.shwo', ['id' => 1], 1)->status);
        $this->assertSame(404, $this->ask('order_cancel', ['id' => 99], 1)->status);
        $this->assertSame(400, $this->ask('order_cancel', ['order' => 1], 1)->status);
    }

    public function testWhatIsPendingStillUsesTheOldFramework(): void
    {
        $this->assertSame('Enviar a: Calle Mayor, 1', $this->ask('etiqueta', ['pedido' => 1], 1)->body);
    }

    public function testAPublicRouteHasToSayIt(): void
    {
        $route = new Route(fn(array $input, ?int $customerId) => ['hello' => 'world'], Access::Everyone);

        $this->assertSame(200, (new NewApp())->run($route, [], null)->status);
    }

    private function ask(string $action, array $input, ?int $customerId): Response
    {
        $oldApp = new App();
        OrderModule::register($oldApp);
        $routes = Routes::all(new OrderController(new Orders($this->db)));

        return (new FrontDoor($routes, new NewApp(), $oldApp))->handle($action, $input, $customerId);
    }
}
