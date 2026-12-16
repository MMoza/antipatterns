<?php

declare(strict_types=1);

namespace Tests\Naming;

use AntiPatterns\Naming\solution\OrderAction;
use AntiPatterns\Naming\solution\OrderController;
use AntiPatterns\Naming\solution\OrderPanel;
use AntiPatterns\Naming\solution\OrderService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Tests de la solucion: cada accion se pide por su nombre.
 */
class OrderControllerTest extends TestCase
{
    use StoreWithOneOrder;

    public function testTheInvoiceButtonSendsTheInvoice(): void
    {
        $this->assertSame('Hecho', $this->panel()->sendInvoice(1));

        $this->assertSame(1, $this->invoices());
        $this->assertSame('new', $this->order()['status']);
    }

    public function testTheCouponButtonAppliesTheCoupon(): void
    {
        $this->panel()->applyCoupon(1);

        $this->assertSame(10, $this->order()['discount']);
        $this->assertSame('Llamar antes', $this->order()['note']);
    }

    /** Todos los nombres del enum llegan a su metodo. */
    public function testEveryNameHasItsAction(): void
    {
        $data = ['id' => 1, 'text' => 'Regalo', 'percent' => 15];
        $controller = $this->controller();

        $controller->handle('ship', $data);
        $this->assertSame('shipped', $controller->handle('show', $data)['status']);
        $controller->handle('cancel', $data);
        $this->assertSame('cancelled', $this->order()['status']);
        $controller->handle('add-note', $data);
        $this->assertSame('Regalo', $this->order()['note']);
        $controller->handle('apply-coupon', $data);
        $this->assertSame(15, $this->order()['discount']);
        $controller->handle('send-invoice', $data);
        $this->assertSame(1, $this->invoices());
        $controller->handle('delete', $data);
        $this->assertFalse($this->order());

        $this->assertEqualsCanonicalizing(array_column(OrderAction::cases(), 'value'), $this->logged());
    }

    public function testAnUnknownNameIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('La accion "archive" no existe');

        $this->controller()->handle('archive', ['id' => 1]);
    }

    public function testTheLogSaysWhatHappened(): void
    {
        $this->controller()->handle('delete', ['id' => 1]);

        $this->assertSame(['delete'], $this->logged());
    }

    private function panel(): OrderPanel
    {
        return new OrderPanel(new OrderService($this->db));
    }

    private function controller(): OrderController
    {
        return new OrderController($this->db, new OrderService($this->db));
    }
}
