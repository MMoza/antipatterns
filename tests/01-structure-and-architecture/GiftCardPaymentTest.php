<?php

declare(strict_types=1);

namespace Tests\StructureAndArchitecture;

use AntiPatterns\Common\Database;
use AntiPatterns\StructureAndArchitecture\antipattern\GiftCards\GiftCardPayment as MixedPayment;
use AntiPatterns\StructureAndArchitecture\FileStorage;
use AntiPatterns\StructureAndArchitecture\solution\GiftCards\DatabaseGiftCards;
use AntiPatterns\StructureAndArchitecture\solution\GiftCards\GiftCardPayment;
use AntiPatterns\StructureAndArchitecture\solution\GiftCards\HtmlReceipts;
use DateTimeImmutable;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * El mismo pago, con las reglas mezcladas con la infraestructura (#8) y con cada cosa en su sitio.
 */
class GiftCardPaymentTest extends TestCase
{
    private PDO $db;
    private FileStorage $storage;

    protected function setUp(): void
    {
        Database::reset();
        $this->db = Database::getInstance();
        $this->db->exec('CREATE TABLE gift_cards (code TEXT, balance REAL, expires_at TEXT)');
        $this->db->exec("INSERT INTO gift_cards VALUES ('REGALO', 50, '2999-12-31'), ('VIEJA', 50, '2020-01-01')");
        $this->storage = new FileStorage();
    }

    protected function tearDown(): void
    {
        Database::reset();
    }

    public function testAnExpiredCardDoesNotExist(): void
    {
        $this->assertSame('Esa tarjeta no existe', $this->mixed()->pay('VIEJA', 30.0));
    }

    public function testAFailedReceiptSpendsTheMoneyAndShowsAnError(): void
    {
        $this->storage->available = false;

        try {
            $this->mixed()->pay('REGALO', 30.0);
            $this->fail('Tenia que fallar');
        } catch (RuntimeException) {
            $this->assertSame(20.0, $this->balance('REGALO'));
        }
    }

    public function testAnExpiredCardSaysSo(): void
    {
        $this->assertSame('Esa tarjeta esta caducada', $this->pay('VIEJA', 30.0));
        $this->assertSame('Esa tarjeta no existe', $this->pay('INVENTADA', 30.0));
        $this->assertSame(50.0, $this->balance('VIEJA'));
    }

    public function testAFailedReceiptDoesNotHideThePayment(): void
    {
        $this->storage->available = false;

        $this->assertSame('Pago hecho. Te enviaremos el recibo mas tarde', $this->pay('REGALO', 30.0));
        $this->assertSame(20.0, $this->balance('REGALO'));
    }

    public function testBothStoreTheSameReceipt(): void
    {
        $this->assertSame('Pago hecho', $this->mixed()->pay('REGALO', 30.0));
        $before = $this->storage->files;

        $this->db->exec('UPDATE gift_cards SET balance = 50');
        $this->assertSame('Pago hecho', $this->pay('REGALO', 30.0));

        $this->assertSame($before, $this->storage->files);
        $this->assertStringContainsString('Te quedan 20.', $before['receipts/REGALO.html']);
    }

    private function mixed(): MixedPayment
    {
        return new MixedPayment($this->db, $this->storage);
    }

    private function pay(string $code, float $amount): string
    {
        $payment = new GiftCardPayment(new DatabaseGiftCards($this->db), new HtmlReceipts($this->storage));

        return $payment->pay($code, $amount, new DateTimeImmutable('2026-06-01'));
    }

    private function balance(string $code): float
    {
        return $this->db->query("SELECT balance FROM gift_cards WHERE code = '$code'")->fetchColumn();
    }
}
