<?php

declare(strict_types=1);

namespace AntiPatterns\Deployment\solution;

/**
 * Dice si una funcion esta encendida para un cliente.
 */
class Features
{
    /** @param array<string, int> $percentages funcion => porcentaje de clientes que la ven */
    public function __construct(private array $percentages)
    {
        // Un nombre mal escrito en el fichero da un error, no una funcion apagada
        array_map(Feature::from(...), array_keys($percentages));
    }

    /** El fichero se puede cambiar sin publicar codigo nuevo. */
    public static function fromFile(string $path): self
    {
        return new self(json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR));
    }

    /** El mismo cliente recibe siempre la misma respuesta. */
    public function isOn(Feature $feature, int $customerId): bool
    {
        // Lo que no esta en el fichero, esta apagado
        $percentage = $this->percentages[$feature->value] ?? 0;

        return crc32("{$feature->value}-$customerId") % 100 < $percentage;
    }
}
