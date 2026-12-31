<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\data\repository;

/**
 * Los pedidos como una coleccion: se piden y se guardan objetos, nunca filas.
 */
interface OrderRepository
{
    /** @throws OrderNotFound */
    public function get(int $id): Order;

    public function save(Order $order): void;

    /** @return list<Order> Los pendientes de un cliente, del mas antiguo al mas nuevo */
    public function pendingFor(string $customer): array;
}
