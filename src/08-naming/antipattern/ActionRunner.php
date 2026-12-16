<?php

declare(strict_types=1);

namespace AntiPatterns\Naming\antipattern;

use PDO;

/**
 * ActionRunner - Antipatron: Action Numbers Instead of Names.
 *
 * Todo lo que se puede hacer con un pedido se pide con un numero:
 *
 * - run(): para saber que hace el 12 hay que venir a leerlo
 * - run(): el 30 esta dos veces y el segundo nunca se ejecuta
 * - run(): un numero que no existe no da ningun error
 * - log(): el registro guarda el numero, no lo que paso
 */
class ActionRunner
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // #74 Siete acciones y ningun nombre
    public function run(int $action, array $data): array
    {
        $this->log($action, $data['id']);

        switch ($action) {
            case 1:
                $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id');
                $stmt->execute(['id' => $data['id']]);
                return $stmt->fetch() ?: [];

            case 2:
                return $this->write("UPDATE orders SET status = 'shipped' WHERE id = :id", ['id' => $data['id']]);

            case 3:
                return $this->write("UPDATE orders SET status = 'cancelled' WHERE id = :id", ['id' => $data['id']]);

            case 12:
                return $this->write('INSERT INTO invoices (order_id) VALUES (:id)', ['id' => $data['id']]);

            case 21:
                return $this->write('DELETE FROM orders WHERE id = :id', ['id' => $data['id']]);

            case 30:
                return $this->write(
                    'UPDATE orders SET note = :note WHERE id = :id',
                    ['id' => $data['id'], 'note' => $data['text'] ?? ''],
                );

            // Se anadio despues, sin ver que el 30 ya estaba usado
            case 30:
                return $this->write(
                    'UPDATE orders SET discount = :percent WHERE id = :id',
                    ['id' => $data['id'], 'percent' => $data['percent']],
                );

            default:
                // Numero desconocido: no hace nada y no avisa
                return [];
        }
    }

    // #74 Meses despues, "21" no explica que paso con el pedido
    private function log(int $action, int $orderId): void
    {
        $this->write(
            'INSERT INTO action_log (order_id, action) VALUES (:id, :action)',
            ['id' => $orderId, 'action' => $action],
        );
    }

    private function write(string $sql, array $params): array
    {
        $this->db->prepare($sql)->execute($params);

        return [];
    }
}
