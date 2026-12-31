<?php

declare(strict_types=1);

namespace AntiPatterns\Architecture\data\repository;

/**
 * Los mismos pedidos en un array: para tests rapidos y sin base de datos.
 */
final class InMemoryOrderRepository implements OrderRepository
{
    /** @var array<int, Order> */
    private array $orders = [];

    public function get(int $id): Order
    {
        return isset($this->orders[$id]) ? clone $this->orders[$id] : throw OrderNotFound::withId($id);
    }

    public function save(Order $order): void
    {
        // Guarda una copia, como haria una base de datos
        $this->orders[$order->id] = clone $order;
    }

    public function pendingFor(string $customer): array
    {
        $pending = array_filter(
            $this->orders,
            fn (Order $order) => $order->customer === $customer && $order->status() === 'pending',
        );
        ksort($pending);

        return array_values(array_map(fn (Order $order) => clone $order, $pending));
    }
}
