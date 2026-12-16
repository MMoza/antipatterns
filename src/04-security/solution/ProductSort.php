<?php

declare(strict_types=1);

namespace AntiPatterns\Security\solution;

/**
 * ProductSort - Formas de ordenar el catalogo.
 *
 * Un nombre de columna no se puede enviar como parametro. Por eso
 * se elige de una lista cerrada, escrita en el codigo.
 */
enum ProductSort: string
{
    case Name = 'name';
    case Price = 'price';
    case Newest = 'newest';

    /** Lo que llega de la URL. Si no esta en la lista, se ordena por nombre. */
    public static function fromRequest(string $value): self
    {
        return self::tryFrom($value) ?? self::Name;
    }

    public function column(): string
    {
        return match ($this) {
            self::Name => 'name',
            self::Price => 'price',
            self::Newest => 'id DESC',
        };
    }
}
