<?php

declare(strict_types=1);

namespace AntiPatterns\Observability;

/** El fichero de log, en memoria. Un solo fichero para todas las compras. */
class LogFile
{
    private string $text = '';

    public function write(string $message): void
    {
        $this->text .= rtrim($message) . "\n";
    }

    public function text(): string
    {
        return $this->text;
    }

    /** @return list<string> */
    public function lines(): array
    {
        return $this->text === '' ? [] : explode("\n", rtrim($this->text));
    }

    /** @return list<string> las lineas que contienen el texto, como hace grep */
    public function search(string $text): array
    {
        return array_values(array_filter($this->lines(), fn(string $line) => str_contains($line, $text)));
    }
}
