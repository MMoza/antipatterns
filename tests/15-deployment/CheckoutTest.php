<?php

declare(strict_types=1);

namespace Tests\Deployment;

use AntiPatterns\Deployment\antipattern\Checkout;
use AntiPatterns\Deployment\Carrier;
use AntiPatterns\Deployment\Mailer;
use Error;
use PHPUnit\Framework\TestCase;

/**
 * Tests que demuestran los problemas de encender y apagar con comentarios (#95).
 */
class CheckoutTest extends TestCase
{
    private const ORDER = ['id' => 7, 'customer_id' => 1, 'email' => 'ana@example.com', 'total' => 50.0];

    public function testShippingIsHalfOn(): void
    {
        $result = (new Checkout(new Carrier(), new Mailer()))->buy(self::ORDER);

        $this->assertSame('Envio del pedido 7', $result['carrier']);
        $this->assertSame(50.0, $result['total']);
    }

    public function testNobodyReceivesTheEmail(): void
    {
        $mailer = new Mailer();

        (new Checkout(new Carrier(), $mailer))->buy(self::ORDER);

        $this->assertSame([], $mailer->sent());
    }

    /** El metodo cambio de nombre, y nadie reviso la linea comentada. */
    public function testTheCommentedLineNoLongerWorks(): void
    {
        $checkout = $this->uncomment('$this->mailer->sendConfirmation(');

        $this->expectException(Error::class);
        $this->expectExceptionMessage('undefined method');

        $checkout->buy(self::ORDER);
    }

    /** Hace lo mismo que una persona: quita las dos barras y ejecuta el resultado. */
    private function uncomment(string $line): object
    {
        $source = file_get_contents(__DIR__ . '/../../src/15-deployment/antipattern/Checkout.php');
        $this->assertStringContainsString("// $line", $source);
        $source = str_replace(
            ["// $line", 'class Checkout', '<?php', 'declare(strict_types=1);'],
            [$line, 'class UncommentedCheckout', '', ''],
            $source,
        );
        eval($source);

        return new \AntiPatterns\Deployment\antipattern\UncommentedCheckout(new Carrier(), new Mailer());
    }
}
