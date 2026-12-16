<?php

declare(strict_types=1);

namespace AntiPatterns\HomemadeFramework\antipattern;

/**
 * Las acciones de los pedidos. Cada una es de una epoca y lee los datos a su manera.
 */
class OrderModule
{
    public static function register(App $app): void
    {
        // #91: aqui _ queria decir "de uso interno", pero el framework lo entiende de otra forma
        $app->add('_orders', function () {
            return App::helper('orders');
        });

        $app->add('order.show', function ($params) {
            return App::helper('order', $params['id']);
        });

        $app->add('order_cancel', function () {
            return App::helper('cancel', App::helper('param', 'order_id'));
        });

        $app->add('etiqueta', function () {
            $order = App::helper('order', App::$params['pedido']);

            return 'Enviar a: ' . $order['address'];
        });
    }
}
