<?php

declare(strict_types=1);

namespace Tests\Naming;

use AntiPatterns\Naming\antipattern\ActionRunner;
use AntiPatterns\Naming\antipattern\OrderPanel;
use PHPUnit\Framework\TestCase;

/**
 * Tests que demuestran los problemas de pedir acciones con numeros (#74).
 */
class OrderPanelTest extends TestCase
{
    use StoreWithOneOrder;

    public function testTheRightNumberWorks(): void
    {
        $runner = new ActionRunner($this->db);
        $runner->run(2, ['id' => 1]);

        $this->assertSame('shipped', $runner->run(1, ['id' => 1])['status']);
    }

    /** El boton de la factura usa 21 en lugar de 12. */
    public function testTheInvoiceButtonDeletesTheOrder(): void
    {
        $this->assertSame('Hecho', $this->panel()->sendInvoice(1));

        $this->assertFalse($this->order());
        $this->assertSame(0, $this->invoices());
    }

    /** Se ejecuta el primer 30: no hay descuento y la nota se borra. */
    public function testTheCouponButtonErasesTheNote(): void
    {
        $this->assertSame('Hecho', $this->panel()->applyCoupon(1));

        $this->assertSame(0, $this->order()['discount']);
        $this->assertSame('', $this->order()['note']);
    }

    public function testAnUnknownNumberSaysNothing(): void
    {
        $before = $this->order();

        $this->assertSame('Hecho', $this->panel()->archive(1));
        $this->assertSame($before, $this->order());
    }

    public function testTheLogOnlyHasNumbers(): void
    {
        $this->panel()->sendInvoice(1);

        $this->assertSame(['21'], $this->logged());
    }

    private function panel(): OrderPanel
    {
        return new OrderPanel(new ActionRunner($this->db));
    }
}
