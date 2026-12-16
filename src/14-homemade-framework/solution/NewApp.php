<?php

declare(strict_types=1);

namespace AntiPatterns\HomemadeFramework\solution;

use AntiPatterns\HomemadeFramework\OrderNotFound;
use InvalidArgumentException;

/**
 * Ocupa el sitio de un framework conocido, como Symfony o Laravel.
 *
 * Este laboratorio no instala dependencias. En un proyecto real esta clase no se escribe.
 */
class NewApp
{
    public function run(Route $route, array $input, ?int $customerId): Response
    {
        if ($route->access === Access::Customer && $customerId === null) {
            return Response::json(401, ['error' => 'Hay que iniciar sesion']);
        }

        try {
            return Response::json(200, ($route->handler)($input, $customerId));
        } catch (InvalidArgumentException $error) {
            return Response::json(400, ['error' => $error->getMessage()]);
        } catch (OrderNotFound $error) {
            return Response::json(404, ['error' => $error->getMessage()]);
        }
    }
}
