<?php

declare(strict_types=1);

namespace AntiPatterns\HomemadeFramework\antipattern;

use AntiPatterns\Common\Database;

/**
 * Antipatron #91 - Homemade Framework Syndrome.
 *
 * El framework de la casa. Ha crecido durante anos y sus reglas no estan escritas.
 */
class App
{
    public static ?int $user = null;
    public static array $params = [];

    private array $actions = [];

    public function add(string $action, callable $code): void
    {
        $this->actions[$action] = $code;
    }

    public function run(string $action, array $params = []): string
    {
        self::$params = $params;

        // #91: si el nombre empieza por _ no hace falta usuario
        if ($action[0] !== '_' && !self::helper('auth')) {
            return 'Acceso denegado';
        }

        // Si la accion no existe, responde vacio
        $code = $this->actions[$action] ?? fn() => '';
        $result = $code($params);

        return is_array($result) ? json_encode($result) : (string) $result;
    }

    /** Hace de todo. Cada modulo ha ido anadiendo lo suyo. */
    public static function helper(string $action, mixed $data = null): mixed
    {
        switch ($action) {
            case 'db':
                return Database::getInstance();
            case 'auth':
                return self::$user !== null;
            case 'param':
                return self::$params[$data] ?? null;
            case 'orders':
                return self::helper('db')->query('SELECT * FROM orders ORDER BY id')->fetchAll();
            case 'order':
                $query = self::helper('db')->prepare('SELECT * FROM orders WHERE id = ? AND customer_id = ?');
                $query->execute([$data, self::$user]);

                return $query->fetch();
            case 'cancel':
                $query = self::helper('db')->prepare(
                    "UPDATE orders SET status = 'cancelled' WHERE id = ? AND customer_id = ?"
                );
                $query->execute([$data, self::$user]);

                return 'OK';
        }

        // Si te equivocas de nombre, devuelve null
        return null;
    }
}
