<?php

declare(strict_types=1);

namespace AntiPatterns\Naming\solution;

use InvalidArgumentException;

/**
 * OrderAction - Todo lo que se puede pedir desde fuera, por su nombre.
 *
 * Dos acciones no pueden llamarse igual: PHP no compila el archivo.
 */
enum OrderAction: string
{
    case Show = 'show';
    case Ship = 'ship';
    case Cancel = 'cancel';
    case SendInvoice = 'send-invoice';
    case Delete = 'delete';
    case AddNote = 'add-note';
    case ApplyCoupon = 'apply-coupon';

    /** Un nombre desconocido se rechaza antes de hacer nada. */
    public static function fromRequest(string $name): self
    {
        return self::tryFrom($name)
            ?? throw new InvalidArgumentException("La accion \"$name\" no existe");
    }
}
