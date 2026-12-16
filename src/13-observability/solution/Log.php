<?php

declare(strict_types=1);

namespace AntiPatterns\Observability\solution;

use AntiPatterns\Observability\LogFile;

/**
 * Un log con campos: cada linea es un JSON con el nivel, el suceso y sus datos.
 */
class Log
{
    /** Estos datos no se escriben nunca, aunque alguien los pase por error. */
    private const PRIVATE_FIELDS = ['card', 'password'];

    public function __construct(
        private LogFile $file,
        private Level $minimum = Level::Info,
        private array $context = [],
    ) {
    }

    /** Una copia de este log que anade los datos a todas sus lineas. */
    public function with(array $context): self
    {
        return new self($this->file, $this->minimum, [...$this->context, ...$context]);
    }

    public function debug(string $event, array $data = []): void
    {
        $this->write(Level::Debug, $event, $data);
    }

    public function info(string $event, array $data = []): void
    {
        $this->write(Level::Info, $event, $data);
    }

    public function error(string $event, array $data = []): void
    {
        $this->write(Level::Error, $event, $data);
    }

    private function write(Level $level, string $event, array $data): void
    {
        // Lo que no llega al nivel minimo no se guarda
        if ($level->value < $this->minimum->value) {
            return;
        }

        $fields = ['level' => $level->name, 'event' => $event, ...$this->context, ...$data];

        $this->file->write(json_encode($this->hidePrivate($fields), JSON_THROW_ON_ERROR));
    }

    /** Busca tambien dentro de los datos anidados. */
    private function hidePrivate(array $fields): array
    {
        foreach ($fields as $name => $value) {
            if (in_array($name, self::PRIVATE_FIELDS, true)) {
                $fields[$name] = '***';
            } elseif (is_array($value)) {
                $fields[$name] = $this->hidePrivate($value);
            }
        }

        return $fields;
    }
}
