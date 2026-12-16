# 11 - Concurrency / Concurrencia y consistencia

## El problema

Una web atiende varias peticiones a la vez. Entre mirar un dato y usarlo pasa un tiempo, y en ese hueco otra peticion puede cambiarlo.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad | Estado |
|---|---|---|---|---|
| 82 | **Check-Then-Act Race Condition** | `if ($stock >= 1)` y un `UPDATE` mas tarde | 🔴 Critico | Implementado |
| 83-85 | Resto del grupo | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | | Pendiente |

## 82. Check-Then-Act Race Condition

El ejemplo es la compra de la ultima unidad: `antipattern/Checkout.php`.

```php
if ($product['stock'] < 1) {
    return false;
}

$this->payments->charge($customer, $product['price']);

$this->db->prepare('UPDATE products SET stock = stock - 1 WHERE id = :id')
    ->execute(['id' => $productId]);
```

### Por que es un problema

- **El dato caduca**: dos clientes ven la misma unidad
- **El hueco es grande**: entre mirar y restar hay un cobro a un servicio externo
- **Se actua a ciegas**: la ultima unidad se vende dos veces y el stock queda en -1
- **Ventas perdidas**: 10 tazas, una venta y cinco que llegan dan 15 en lugar de 14
- **No pasa solo con el stock**: una tarjeta de 50 euros abona 100
- **No se ve al probar**: de uno en uno funciona siempre

## Solucion

La condicion y el cambio van en la misma instruccion:

```sql
UPDATE products SET stock = stock - 1 WHERE id = ? AND stock >= 1
```

Si no cambia ninguna fila, no quedaban unidades. Se reserva antes de cobrar y, si el pago falla, se devuelve.

```
src/11-concurrency/solution/
├── Checkout.php     # Reserva, cobra y guarda el pedido
└── StoreSchema.php  # La tabla no acepta un stock negativo
```

`AtTheSameTime` y `SlowServices` simulan dos peticiones a la vez con `Fiber`, siempre en el mismo orden. Asi los tests no dependen de la suerte.

### Comparativa

| Aspecto | Antes | Despues |
|---|---|---|
| Dos clientes y una unidad | 2 ventas | 1 venta |
| Stock final | -1 | 0 |
| El cliente que llega tarde | Paga y no recibe nada | No paga |
| 10 tazas, una venta y cinco nuevas | 15 | 14 |
| Tarjeta de 50 usada dos veces | 100 euros | 50 euros |

## Tests

```bash
# Tests del antipatron (demuestran los problemas)
vendor/bin/phpunit tests/11-concurrency/CheckoutTest.php

# Tests de la solucion
vendor/bin/phpunit tests/11-concurrency/CheckoutSolutionTest.php
```

## Demo

```bash
php examples/11-concurrency.php
```

## Antipatrones relacionados

- [06 - Database Design](../06-database-design/README.md)
- [10 - Integrations](../10-integrations/README.md)
