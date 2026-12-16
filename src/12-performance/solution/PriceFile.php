<?php

declare(strict_types=1);

namespace AntiPatterns\Performance\solution;

use Generator;
use RuntimeException;

/**
 * Lee un fichero de precios de linea en linea.
 */
class PriceFile
{
    /**
     * Con yield entrega una linea, espera a que se use y lee la siguiente.
     *
     * @return Generator<int, float> producto => precio
     */
    public static function read(string $path): Generator
    {
        $file = fopen($path, 'r');
        if ($file === false) {
            throw new RuntimeException("No se puede abrir $path");
        }

        try {
            while (($line = fgets($file)) !== false) {
                [$productId, $price] = explode(';', trim($line));

                yield (int) $productId => (float) $price;
            }
        } finally {
            fclose($file);
        }
    }
}
