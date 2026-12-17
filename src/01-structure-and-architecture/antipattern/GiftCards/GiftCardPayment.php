<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\GiftCards;

use AntiPatterns\StructureAndArchitecture\FileStorage;
use PDO;

/**
 * Antipatron #8 - Infrastructure Leakage.
 *
 * Pagar con una tarjeta regalo. Las reglas estan mezcladas con SQL, HTML y archivos.
 */
class GiftCardPayment
{
    public function __construct(private PDO $db, private FileStorage $storage)
    {
    }

    public function pay(string $code, float $amount): string
    {
        // #8: la regla "no puede estar caducada" esta dentro de la consulta
        $query = $this->db->prepare("SELECT * FROM gift_cards WHERE code = ? AND expires_at >= date('now')");
        $query->execute([$code]);
        $card = $query->fetch();

        if (!$card) {
            // #8: caducada o inventada? Desde aqui ya no se distinguen
            return 'Esa tarjeta no existe';
        }

        if ($card['balance'] < $amount) {
            return 'No queda saldo suficiente';
        }

        $update = $this->db->prepare('UPDATE gift_cards SET balance = balance - ? WHERE code = ?');
        $update->execute([$amount, $code]);

        // #8: para cambiar el diseno del recibo hay que tocar el codigo que cobra
        $left = $card['balance'] - $amount;
        $html = "<h1>Recibo</h1><p>Has pagado $amount euros. Te quedan $left.</p>";

        // #8: si esto falla, el cliente ve un error, pero el saldo ya se ha gastado
        $this->storage->put("receipts/$code.html", $html);

        return 'Pago hecho';
    }
}
