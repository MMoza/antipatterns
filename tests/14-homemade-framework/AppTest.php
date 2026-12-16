<?php

declare(strict_types=1);

namespace Tests\HomemadeFramework;

use AntiPatterns\Common\Database;
use AntiPatterns\HomemadeFramework\antipattern\App;
use AntiPatterns\HomemadeFramework\antipattern\OrderModule;
use AntiPatterns\HomemadeFramework\OrdersTable;
use PHPUnit\Framework\TestCase;

/**
 * Tests que demuestran los problemas del framework de la casa (#91).
 *
 * Para probar una sola accion hay que preparar la base de datos global, el usuario
 * global y el framework entero.
 */
class AppTest extends TestCase
{
    private App $app;

    protected function setUp(): void
    {
        Database::reset();
        OrdersTable::create(Database::getInstance());
        App::$user = 1;
        $this->app = new App();
        OrderModule::register($this->app);
    }

    protected function tearDown(): void
    {
        App::$user = null;
        App::$params = [];
        Database::reset();
    }

    public function testOneCharacterSkipsTheLogin(): void
    {
        App::$user = null;

        $this->assertSame('Acceso denegado', $this->app->run('order.show', ['id' => 1]));
        $this->assertCount(3, json_decode($this->app->run('_orders'), true));
    }

    public function testEachActionUsesAnotherNameForTheOrder(): void
    {
        $this->assertStringContainsString('Calle Mayor', $this->app->run('order.show', ['id' => 1]));
        $this->assertSame('OK', $this->app->run('order_cancel', ['order_id' => 1]));
        $this->assertSame('Enviar a: Calle Mayor, 1', $this->app->run('etiqueta', ['pedido' => 1]));
    }

    public function testItSaysOkButTheOrderIsNotCancelled(): void
    {
        $this->assertSame('OK', $this->app->run('order_cancel', ['id' => 1]));
        $this->assertSame('paid', OrdersTable::status(Database::getInstance(), 1));
        $this->assertSame('OK', $this->app->run('order_cancel', ['order_id' => 99]));
    }

    public function testATypoReturnsNothing(): void
    {
        $this->assertSame('', $this->app->run('order.shwo', ['id' => 1]));
        $this->assertNull(App::helper('oders'));
    }

    /** Los datos de la ultima peticion siguen ahi. */
    public function testTheDataOfTheLastRequestStays(): void
    {
        $this->app->run('order_cancel', ['order_id' => 1]);

        $this->assertSame(1, App::helper('param', 'order_id'));
    }
}
