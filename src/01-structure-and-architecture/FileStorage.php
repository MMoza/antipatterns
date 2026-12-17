<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture;

use RuntimeException;

/** Hace de almacenamiento en la nube. Se puede apagar para ver que pasa cuando falla. */
final class FileStorage
{
    /** @var array<string, string> contenido de cada archivo */
    public array $files = [];

    public bool $available = true;

    public function put(string $path, string $content): void
    {
        if (!$this->available) {
            throw new RuntimeException('El almacenamiento no responde');
        }

        $this->files[$path] = $content;
    }
}
