<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\GiftCards;

use DateTimeImmutable;
use PDO;

/**
 * Las tarjetas, en una tabla. Busca y guarda: no decide nada.
 */
final class DatabaseGiftCards implements GiftCards
{
    public function __construct(private PDO $db)
    {
    }

    public function find(string $code): ?GiftCard
    {
        $query = $this->db->prepare('SELECT * FROM gift_cards WHERE code = ?');
        $query->execute([$code]);
        $row = $query->fetch();

        return $row
            ? new GiftCard($row['code'], $row['balance'], new DateTimeImmutable($row['expires_at']))
            : null;
    }

    public function save(GiftCard $card): void
    {
        $query = $this->db->prepare('UPDATE gift_cards SET balance = ? WHERE code = ?');
        $query->execute([$card->balance, $card->code]);
    }
}
