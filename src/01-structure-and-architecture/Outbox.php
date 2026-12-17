<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture;

/**
 * Buzon de salida. Guarda los correos para que los tests y la demo puedan leerlos.
 */
final class Outbox
{
    /** @var list<string> */
    public array $messages = [];

    public function send(string $message): void
    {
        $this->messages[] = $message;
    }
}
