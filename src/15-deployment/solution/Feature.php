<?php

declare(strict_types=1);

namespace AntiPatterns\Deployment\solution;

/**
 * Todas las funciones que se pueden encender y apagar.
 */
enum Feature: string
{
    case NewDiscount = 'new_discount';
    case Shipping = 'shipping';
    case ConfirmationEmail = 'confirmation_email';

    /** El dia en que el interruptor ya deberia estar borrado del codigo. */
    public function removeBy(): string
    {
        return match ($this) {
            self::NewDiscount => '2027-03-31',
            self::Shipping => '2027-01-31',
            self::ConfirmationEmail => '2027-01-31',
        };
    }

    /** @return list<self> los interruptores que ya sobran */
    public static function expired(string $today): array
    {
        return array_values(array_filter(
            self::cases(),
            fn(self $feature): bool => $feature->removeBy() < $today,
        ));
    }
}
