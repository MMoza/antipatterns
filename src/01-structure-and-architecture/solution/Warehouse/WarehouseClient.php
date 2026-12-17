<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Warehouse;

use AntiPatterns\StructureAndArchitecture\Sender;

/**
 * Habla con el almacen que le digan, en nombre de la tienda que le digan.
 */
class WarehouseClient
{
    public function __construct(
        private Sender $sender,
        private string $url,
        private int $shopId,
    ) {
    }

    public function sendOrder(int $orderId): void
    {
        $this->post('orders', ['order' => $orderId]);
    }

    public function askForStock(string $sku): void
    {
        $this->post('stock', ['sku' => $sku]);
    }

    /** El unico sitio que monta la direccion y anade la tienda. */
    private function post(string $path, array $data): void
    {
        $this->sender->post("{$this->url}/$path", [...$data, 'shop' => $this->shopId]);
    }
}
