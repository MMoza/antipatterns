<?php

declare(strict_types=1);

namespace AntiPatterns\Security\solution;

use PDO;

/**
 * CustomerRepository - Acceso y datos de los clientes.
 */
final class CustomerRepository
{
    public function __construct(
        private readonly PDO $db,
    ) {}

    /** La consulta busca por email. La contrasena se comprueba despues, en PHP. */
    public function login(string $email, string $password): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, is_admin, password
             FROM customers
             WHERE email = :email'
        );
        $stmt->execute(['email' => $email]);
        $customer = $stmt->fetch();

        if (!$customer || !password_verify($password, $customer['password'])) {
            return null;
        }

        unset($customer['password']);

        return $customer;
    }

    /** El telefono se guarda como texto, contenga lo que contenga. */
    public function updatePhone(int $customerId, string $phone): void
    {
        $stmt = $this->db->prepare(
            'UPDATE customers
             SET phone = :phone
             WHERE id = :id'
        );
        $stmt->execute(['phone' => $phone, 'id' => $customerId]);
    }
}
