<?php

declare(strict_types=1);

namespace Tests\DataModeling;

use AntiPatterns\DataModeling\solution\ReturnStatus;
use AntiPatterns\DataModeling\solution\ValueObjects\CalendarDate;
use AntiPatterns\DataModeling\solution\ValueObjects\Money;
use AntiPatterns\DataModeling\solution\ValueObjects\OrderId;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ValueError;

/**
 * Cada tipo se prueba solo, sin base de datos.
 */
class ValueObjectsTest extends TestCase
{
    public function testMoneyAddsExactly(): void
    {
        $total = Money::fromAmount(39.99)->add(Money::fromAmount(19.99));

        $this->assertSame(5998, $total->cents);
        $this->assertFalse($total->isGreaterThan(Money::fromAmount(59.98)));
    }

    #[DataProvider('invalidAmounts')]
    public function testMoneyMustBePositive(float $amount): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::fromAmount($amount);
    }

    public static function invalidAmounts(): array
    {
        return [[-10.0], [0.0], [0.001]];
    }

    #[DataProvider('invalidDates')]
    public function testDateRejectsAmbiguousOrMissingDays(string $text): void
    {
        $this->expectException(InvalidArgumentException::class);

        CalendarDate::fromString($text);
    }

    public static function invalidDates(): array
    {
        return [['04/05/2026'], ['2026-02-30'], ['2026-4-5'], ['manana por la tarde'], ['']];
    }

    public function testDateCountsDays(): void
    {
        $delivered = CalendarDate::fromString('2026-03-20');

        $this->assertSame(45, CalendarDate::fromString('2026-05-04')->daysSince($delivered));
        $this->assertSame(-1, CalendarDate::fromString('2026-03-19')->daysSince($delivered));
    }

    public function testIdMustBePositive(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new OrderId(0);
    }

    public function testStatusOnlyAcceptsKnownNumbers(): void
    {
        $this->assertTrue(ReturnStatus::from(2)->isOpen());
        $this->expectException(ValueError::class);

        ReturnStatus::from(9);
    }
}
