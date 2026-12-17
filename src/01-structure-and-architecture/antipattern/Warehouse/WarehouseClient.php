<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Warehouse;

use AntiPatterns\StructureAndArchitecture\Sender;

/**
 * Habla con el almacen que prepara los paquetes.
 */
class WarehouseClient
{
    public function __construct(private Sender $sender)
    {
    }

    public function sendOrder(int $orderId): void
    {
        // #7: siempre el almacen de verdad, tambien cuando haces pruebas
        $this->sender->post('https://warehouse.example.com/orders', [
            'order' => $orderId,
            // #7: que es este numero? Aqui no lo dice
            'shop' => 579314,
        ]);
    }

    public function askForStock(string $sku): void
    {
        // #7: el almacen se mudo y aqui nadie cambio la direccion
        $this->sender->post('https://old-warehouse.example.com/stock', [
            'sku' => $sku,
            'shop' => 579314,
        ]);
    }
}
