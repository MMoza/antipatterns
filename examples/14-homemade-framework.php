#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Common\Database;
use AntiPatterns\HomemadeFramework\antipattern\App;
use AntiPatterns\HomemadeFramework\antipattern\OrderModule;
use AntiPatterns\HomemadeFramework\OrdersTable;
use AntiPatterns\HomemadeFramework\solution\FrontDoor;
use AntiPatterns\HomemadeFramework\solution\NewApp;
use AntiPatterns\HomemadeFramework\solution\OrderController;
use AntiPatterns\HomemadeFramework\solution\Orders;
use AntiPatterns\HomemadeFramework\solution\Routes;

const CUSTOMER = 1;

/** @param callable(string, array, ?int): string $ask */
function show(callable $ask): void
{
    Database::reset();
    $db = Database::getInstance();
    OrdersTable::create($db);

    echo '   Ver los pedidos sin iniciar sesion  -> ', $ask('_orders', [], null), "\n";
    echo '   Cancelar el 1, con "id"             -> ', $ask('order_cancel', ['id' => 1], CUSTOMER), "\n";
    echo '   Estado del pedido 1                 -> ', OrdersTable::status($db, 1), "\n";
    echo '   Una accion mal escrita              -> "', $ask('order.shwo', ['id' => 1], CUSTOMER), "\"\n";
    echo '   La etiqueta, que sigue en lo antiguo -> ', $ask('etiqueta', ['pedido' => 1], CUSTOMER), "\n\n";
}

$app = new App();
OrderModule::register($app);

echo "=== 14 - Homemade Framework: Homemade Framework Syndrome ===\n\n";

echo "1. ANTES: el framework de la casa\n";
show(function (string $action, array $input, ?int $user) use ($app): string {
    App::$user = $user;

    return $app->run($action, $input);
});

echo "2. DESPUES: el codigo de la tienda, fuera del framework\n";
show(function (string $action, array $input, ?int $user) use ($app): string {
    $controller = new OrderController(new Orders(Database::getInstance()));
    $response = (new FrontDoor(Routes::all($controller), new NewApp(), $app))->handle($action, $input, $user);

    return "{$response->status} {$response->body}";
});

echo "=== Fin del demo ===\n";
