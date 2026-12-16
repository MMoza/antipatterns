<?php

declare(strict_types=1);

namespace AntiPatterns\Security\antipattern;

use PDO;

/**
 * StoreQueries - Antipatron: SQL Injection.
 *
 * Cada metodo pega lo que escribe el cliente dentro de la consulta.
 * La base de datos recibe un solo texto y no sabe que parte es un dato:
 *
 * - searchProducts(): una comilla rompe la busqueda o la amplia
 * - login(): se puede entrar sin saber la contrasena
 * - getOrder(): addslashes() no protege un numero
 * - listProducts(): el orden tambien es parte de la consulta
 * - updatePhone(): un telefono puede cambiar otras columnas
 */
class StoreQueries
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // #24 El texto del buscador acaba dentro de la consulta
    public function searchProducts(string $text): array
    {
        $sql = "SELECT id, name, price
                FROM products
                WHERE name LIKE '%$text%'";

        return $this->db->query($sql)->fetchAll();
    }

    // #24 Si el email cierra la comilla, la contrasena ya no se comprueba
    public function login(string $email, string $password): ?array
    {
        $hash = md5($password);

        $sql = "SELECT id, name, is_admin
                FROM customers
                WHERE email = '$email' AND password = '$hash'";

        $customer = $this->db->query($sql)->fetch();

        return $customer ?: null;
    }

    // #24 addslashes() solo toca las comillas, y aqui no hacen falta
    public function getOrder(int $customerId, string $orderId): ?array
    {
        $safeId = addslashes($orderId);

        $sql = "SELECT id, customer_id, total
                FROM orders
                WHERE customer_id = $customerId AND id = $safeId";

        $order = $this->db->query($sql)->fetch();

        return $order ?: null;
    }

    // #24 El nombre de la columna llega desde la URL: ?sort=price
    public function listProducts(string $sort): array
    {
        $sql = "SELECT id, name, price
                FROM products
                ORDER BY $sort";

        return $this->db->query($sql)->fetchAll();
    }

    // #24 Tambien pasa al escribir: el dato puede anadir otra columna
    public function updatePhone(int $customerId, string $phone): void
    {
        $sql = "UPDATE customers
                SET phone = '$phone'
                WHERE id = $customerId";

        $this->db->exec($sql);
    }
}
