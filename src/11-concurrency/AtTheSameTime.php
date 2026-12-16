<?php

declare(strict_types=1);

namespace AntiPatterns\Concurrency;

use Fiber;

/**
 * AtTheSameTime - Atiende varias peticiones a la vez, siempre en el mismo orden.
 *
 * Todas empiezan y, cuando una espera a un servicio, avanza la siguiente. En una
 * web real el orden cambia cada vez: por eso estos fallos aparecen solo a veces.
 */
final class AtTheSameTime
{
    /** @return list<mixed> Lo que devuelve cada peticion. */
    public static function run(callable ...$requests): array
    {
        $fibers = array_map(fn(callable $request): Fiber => new Fiber($request), $requests);

        foreach ($fibers as $fiber) {
            $fiber->start();
        }

        while ($waiting = array_filter($fibers, fn(Fiber $fiber): bool => !$fiber->isTerminated())) {
            foreach ($waiting as $fiber) {
                $fiber->resume();
            }
        }

        return array_map(fn(Fiber $fiber): mixed => $fiber->getReturn(), $fibers);
    }
}
