<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\domain\boundedcontext\shipping;

/**
 * La frontera: convierte un pedido del catalogo en un paquete de envios.
 * Es la unica clase de envios que conoce el formato del catalogo.
 */
final class FromCatalog
{
    /** @param array<int, Product> $products Los productos tal como los ve envios */
    public function __construct(private array $products)
    {
    }

    /** @param list<array{product: int, quantity: int}> $lines */
    public function parcel(array $lines): Parcel
    {
        // Del catalogo solo llega el id: el resto sale del modelo de envios
        return new Parcel(array_map(
            fn (array $line) => ['product' => $this->products[$line['product']], 'quantity' => $line['quantity']],
            $lines,
        ));
    }
}
