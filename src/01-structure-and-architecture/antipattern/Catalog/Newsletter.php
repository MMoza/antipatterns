<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\antipattern\Catalog;

class Newsletter
{
    public function __construct(private ProductCatalog $catalog)
    {
    }

    /** @return list<string> productos a la venta por menos de 20 euros */
    public function offers(): array
    {
        // #6: para preguntar algo hay que escribir SQL
        $rows = $this->catalog->search('st = 1 AND prc_cents < 2000');

        // #6: aqui nadie se acordo de que el precio viene en centimos
        return array_map(
            fn (array $row): string => "{$row['name']} por solo {$row['prc_cents']} euros",
            $rows,
        );
    }
}
