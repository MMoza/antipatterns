# 13 - Observability / Observabilidad y operacion

## El problema

Cuando algo falla en produccion, el log es casi lo unico que queda para saber que ha pasado. Escribir mucho no ayuda si despues no se puede buscar.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad | Estado |
|---|---|---|---|---|
| 88 | **Log-and-Pray** | `'ERROR: algo ha fallado'` y `print_r($order, true)` | 🟡 Medio | Implementado |
| 89-90 | Resto del grupo | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | | Pendiente |

## 88. Log-and-Pray

El ejemplo es el cobro de un pedido: `antipattern/Checkout.php`.

```php
$this->log->write('DEBUG: pedido = ' . print_r($order, true));

try {
    $this->payments->charge($order['card'], $total);
} catch (PaymentError) {
    $this->log->write('ERROR: algo ha fallado');

    return false;
}

$this->log->write('Fin del proceso. ERROR: no');
```

### Por que es un problema

- **Mensajes vacios**: no dicen que pedido ha fallado ni por que
- **Todo mezclado**: con dos compras a la vez, no se sabe de quien es cada linea
- **El nivel es texto**: buscar `ERROR` en 100 compras da 100 resultados, y solo 3 son fallos
- **Demasiado ruido**: cada compra escribe 30 lineas
- **Datos privados**: la tarjeta y el correo quedan escritos en el log

## Solucion

Una linea por suceso, con campos que se pueden buscar:

```json
{"level":"Error","event":"payment_failed","request_id":"web-2","order_id":2,"reason":"El banco no responde","total":45}
```

```
src/13-observability/solution/
├── Checkout.php  # Escribe el suceso y los datos que hacen falta
├── Level.php     # Debug, Info y Error
└── Log.php       # Anade los datos comunes, filtra por nivel y oculta lo privado
```

`Log` es una version minima para ver como funciona. En un proyecto real se usa una libreria que siga PSR-3, como Monolog.

### Comparativa

| Aspecto | Antes | Despues |
|---|---|---|
| Que dice un fallo | `algo ha fallado` | Pedido, motivo e importe |
| Dos compras a la vez | Lineas mezcladas | Se filtra por `request_id` |
| Buscar errores en 100 compras | 100 resultados | 3 resultados |
| Lineas por compra | 30 | 1 |
| La tarjeta | A la vista | No se escribe |

## Tests

```bash
# Tests del antipatron (demuestran los problemas)
vendor/bin/phpunit tests/13-observability/CheckoutTest.php

# Tests de la solucion
vendor/bin/phpunit tests/13-observability/CheckoutSolutionTest.php
```

## Demo

```bash
php examples/13-observability.php
```

## Antipatrones relacionados

- [05 - Error Handling](../05-error-handling/README.md)
- [10 - Integrations](../10-integrations/README.md)
