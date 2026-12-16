<?php

declare(strict_types=1);

namespace AntiPatterns\HomemadeFramework\solution;

use AntiPatterns\HomemadeFramework\antipattern\App;

/**
 * Recibe todas las peticiones y las reparte entre lo nuevo y lo antiguo.
 */
class FrontDoor
{
    /** Lo que falta por mover. Cuando este vacia, se borra el framework antiguo. */
    private const PENDING = ['etiqueta'];

    /** @param array<string, Route> $routes */
    public function __construct(
        private array $routes,
        private NewApp $newApp,
        private App $oldApp,
    ) {
    }

    public function handle(string $action, array $input, ?int $customerId): Response
    {
        if (isset($this->routes[$action])) {
            return $this->newApp->run($this->routes[$action], $input, $customerId);
        }

        if (in_array($action, self::PENDING, true)) {
            App::$user = $customerId;

            return new Response(200, $this->oldApp->run($action, $input));
        }

        return Response::json(404, ['error' => "No existe la accion $action"]);
    }
}
