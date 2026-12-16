# 06 - Database Design / Bases de datos

## El problema

Pedir una lista y despues hacer una consulta por cada elemento funciona bien con pocos datos. El numero de consultas crece con la lista, y cada una es un viaje a la base de datos.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad | Estado |
|---|---|---|---|---|
| 45 | **N+1 Query Patterns in Loops** | Una consulta por cada vuelta del bucle | 🟠 Alto | Implementado |
| 39-65 | Resto del grupo | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | | Pendiente |

## 45. N+1 Query Patterns in Loops

El ejemplo es la lista de ultimos pedidos: `antipattern/OrderList.php`.

```php
foreach ($lines->fetchAll() as $line) {
    $product = $this->db->prepare('SELECT name FROM products WHERE id = :id');
    $product->execute(['id' => $line['product_id']]);
}
```

### Por que es un problema

- **Crece con la lista**: 101 consultas para 20 pedidos, 501 para 100
- **Un bucle dentro de otro**: 60 de las 101 consultas son de productos
- **Preguntas repetidas**: esas 60 consultas leen solo 5 productos
- **Consultas escondidas**: `unpaid()` parece un filtro y hace 21 consultas
- **Guardado a medias**: si falla la tercera linea, las dos primeras ya estan guardadas

## Solucion

Se pide todo el grupo de una vez y se reparte en memoria.

```
src/06-database-design/solution/
├── OrderList.php            # Pedidos con su cliente, y pedidos sin pagar
└── OrderLineRepository.php  # Lee y guarda las lineas en grupo
```

`src/Common/QueryCounter.php` cuenta las consultas. Los tests lo usan para comprobar que el numero no crece.

Las bases de datos limitan cuantos valores admite una consulta. Con listas muy grandes hay que dividirlas en grupos, dentro de una transaccion si se esta guardando.

### Comparativa

| Aspecto | Antes | Despues |
|---|---|---|
| Listar 20 pedidos | 101 consultas | 2 |
| Listar 100 pedidos | 501 consultas | 2 |
| Buscar los no pagados entre 20 | 21 consultas | 1 |
| Guardar 5 lineas | 5 INSERT | 1 |
| Si falla la tercera linea | Quedan 2 guardadas | No se guarda ninguna |

## Tests

```bash
# Tests del antipatron (demuestran los problemas)
vendor/bin/phpunit tests/06-database-design/OrderListTest.php

# Tests de la solucion
vendor/bin/phpunit tests/06-database-design/OrderListSolutionTest.php
```

## Demo

```bash
php examples/06-database-design.php
```

## Antipatrones relacionados

- [04 - Security](../04-security/README.md)
- [07 - Communication](../07-communication/README.md)
