<?php

declare(strict_types=1);

namespace Tests\StructureAndArchitecture;

use AntiPatterns\StructureAndArchitecture\solution\GiftCards\CardRejected;
use AntiPatterns\StructureAndArchitecture\solution\GiftCards\GiftCard;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Las reglas, solas. Sin tablas, sin archivos y con la fecha que haga falta.
 */
class GiftCardTest extends TestCase
{
    private GiftCard $card;

    protected function setUp(): void
    {
        $this->card = new GiftCard('REGALO', 50.0, expiresAt: new DateTimeImmutable('2026-12-31'));
    }

    public function testItStillWorksOnTheLastDay(): void
    {
        $this->assertSame(20.0, $this->card->pay(30.0, new DateTimeImmutable('2026-12-31'))->balance);
    }

    public function testItIsRejectedTheDayAfter(): void
    {
        $this->expectExceptionObject(new CardRejected('Esa tarjeta esta caducada'));

        $this->card->pay(30.0, new DateTimeImmutable('2027-01-01'));
    }

    public function testItCannotPayMoreThanItsBalance(): void
    {
        $this->assertSame(0.0, $this->card->pay(50.0, new DateTimeImmutable('2026-06-01'))->balance);
        $this->expectExceptionObject(new CardRejected('No queda saldo suficiente'));

        $this->card->pay(51.0, new DateTimeImmutable('2026-06-01'));
    }
}
