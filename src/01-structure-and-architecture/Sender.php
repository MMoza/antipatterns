<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture;

/**
 * Hace de Internet. Apunta cada peticion para que los tests y la demo puedan leerla.
 */
final class Sender
{
    /** @var list<array{url: string, data: array<string, mixed>}> */
    public array $requests = [];

    /** @param array<string, mixed> $data */
    public function post(string $url, array $data): void
    {
        $this->requests[] = ['url' => $url, 'data' => $data];
    }
}
