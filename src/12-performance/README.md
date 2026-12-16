# 12 - Performance / Rendimiento y escalabilidad

## El problema

Un programa que va bien con pocos datos puede dejar de funcionar cuando la tienda crece, sin que nadie haya tocado el codigo.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad | Estado |
|---|---|---|---|---|
| 87 | **Batch Processing via Memory Explosion** | `fetchAll()` de toda la tabla y un array con todos los resultados | 🟠 Alto | Implementado |
| 85-86 | Resto del grupo | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | | Pendiente |

## 87. Batch Processing via Memory Explosion

El ejemplo es el proceso de cada noche, que crea las facturas pendientes: `antipattern/NightlyJob.php`.

```php
$orders = $this->db
    ->query('SELECT * FROM orders WHERE invoiced = 0')
    ->fetchAll();

$invoices = [];
foreach ($orders as $order) {
    $invoices[$order['id']] = $this->invoiceFor($order);
}
```

### Por que es un problema

- **Todo a la vez**: todos los pedidos estan en memoria aunque se usan de uno en uno
- **Dos listas**: ademas de los pedidos, se guardan todas las facturas
- **No hay limite**: 1.000 pedidos ocupan 1,1 MB y 100.000 ocupan 110 MB
- **Se pierde el trabajo**: si se acaba la memoria, no queda ninguna factura guardada
- **No pasa solo con la base de datos**: un fichero de 1,1 MB leido con `file()` ocupa 7 MB

## Solucion

Leer un grupo, guardarlo y pasar al siguiente:

```sql
SELECT ... FROM orders WHERE invoiced = 0 AND id > :last_id ORDER BY id LIMIT 500
```

```
src/12-performance/solution/
├── NightlyJob.php  # Grupos de 500, cada uno en su transaccion
└── PriceFile.php   # Lee el fichero de linea en linea con yield
```

### Por que no OFFSET

Al facturar un grupo, esos pedidos salen de la lista de pendientes. `OFFSET 500` se saltaria entonces otros 500 que no se han facturado. Hay un test que lo demuestra.

### Y fetch() en lugar de fetchAll()

Con SQLite basta para no cargar todas las filas. Con MySQL, PDO trae por defecto el resultado entero a la memoria de PHP aunque se lea con `fetch()`. Los grupos funcionan igual en los dos.

### Comparativa

Medido con PHP 8.5. Las cifras cambian un poco con cada version.

| Aspecto | Antes | Despues |
|---|---|---|
| Memoria con 1.000 pedidos | 1,1 MB | 0,7 MB |
| Memoria con 100.000 pedidos | 110 MB | 0,7 MB |
| 150.000 pedidos y un limite de 128 MB | El proceso muere | Termina |
| Falla la factura 1.200 de 1.500 | 0 guardadas | 1.000 guardadas |
| Fichero de 100.000 precios (1,1 MB) | 7 MB | Menos de 0,1 MB |

`Memory::createInvoicesWithLimit()` lanza otro proceso de PHP, porque quedarse sin memoria no se puede capturar.

## Tests

```bash
# Tests del antipatron (demuestran los problemas)
vendor/bin/phpunit tests/12-performance/NightlyJobTest.php

# Tests de la solucion
vendor/bin/phpunit tests/12-performance/NightlyJobSolutionTest.php
```

## Demo

```bash
php examples/12-performance.php
```

## Antipatrones relacionados

- [06 - Database Design](../06-database-design/README.md)
- [11 - Concurrency](../11-concurrency/README.md)
