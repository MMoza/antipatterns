<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\GiftCards;

use AntiPatterns\StructureAndArchitecture\FileStorage;
use RuntimeException;

/**
 * Los recibos, en HTML y en el almacenamiento. El diseno se cambia aqui.
 */
final class HtmlReceipts implements Receipts
{
    public function __construct(private FileStorage $storage)
    {
    }

    public function deliver(GiftCard $card, float $paid): bool
    {
        $html = "<h1>Recibo</h1><p>Has pagado $paid euros. Te quedan {$card->balance}.</p>";

        try {
            $this->storage->put("receipts/{$card->code}.html", $html);

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }
}
