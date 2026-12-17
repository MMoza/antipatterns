<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\Warehouse;

use RuntimeException;

/**
 * Todo lo que cambia de una maquina a otra, junto y con nombre.
 */
final readonly class Settings
{
    public function __construct(
        public string $databaseDsn,
        public string $exportFolder,
        public string $warehouseUrl,
        public int $shopId,
    ) {
    }

    /**
     * Lee los valores que da cada maquina. Si falta uno, avisa al arrancar y dice cual.
     *
     * @param array<string, string> $environment
     */
    public static function fromEnvironment(array $environment): self
    {
        $read = fn (string $name): string => $environment[$name]
            ?? throw new RuntimeException("Falta el ajuste $name");

        return new self(
            databaseDsn: $read('DATABASE_DSN'),
            exportFolder: $read('EXPORT_FOLDER'),
            warehouseUrl: $read('WAREHOUSE_URL'),
            shopId: (int) $read('SHOP_ID'),
        );
    }
}
