# 16 - Testing / Testing en codigo legacy

## El problema

Un test sirve para avisar cuando algo se rompe. Si todo lo que rodea al codigo es de mentira, el test solo comprueba lo que el mismo ha escrito.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad | Estado |
|---|---|---|---|---|
| 97 | **Mock Everything Syndrome** | Cuatro `createMock()` para probar una compra | 🟡 Medio | Implementado |
| 96, 98 | Resto del grupo | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | | Pendiente |

## 97. Mock Everything Syndrome

El antipatron esta en el propio test: `tests/16-testing/antipattern/CheckoutTest.php`.

```php
$discounts->expects($this->once())->method('apply')->with(50.0, 'DIEZ')->willReturn(45.0);
$stock->expects($this->once())->method('remove')->with(1, 2);
```

### Por que es un problema

- **Nada es de verdad**: ni los precios, ni el cupon, ni el stock, ni el pago
- **El test se da la respuesta**: pone 45 y despues comprueba que sale 45
- **Mira llamadas, no resultados**: no sabe cuanto stock queda
- **No ve los fallos**: el cupon esta roto y la tienda cobra 5 euros en lugar de 45, con el test en verde
- **Molesta al mejorar el codigo**: otra forma de escribir la misma compra lo pone en rojo

## Solucion

Usar las piezas de verdad, con una base de datos en memoria. Solo se imita lo que esta fuera de la tienda, que es el servicio de pagos.

```php
$this->checkout->buy(productId: 1, units: 2, coupon: 'DIEZ');

$this->assertSame([45.0], $this->payments->charged);
```

```
tests/16-testing/solution/
├── CheckoutTest.php   # La compra, con piezas de verdad
└── FakePayments.php   # Apunta los cobros en lugar de cobrar

src/16-testing/solution/
└── CouponDiscounts.php  # El fallo que encuentra el test nuevo, corregido
```

`Experiment` cambia una pieza dentro de un test y lo ejecuta otra vez. Asi se comprueba que color da cada uno.

### Comparativa

| Aspecto | Antes | Despues |
|---|---|---|
| Piezas de mentira | 4 de 4 | 1 de 4 |
| El cupon esta roto | Verde | Rojo |
| Otro codigo con el mismo resultado | Rojo | Verde |
| Que comprueba del stock | Que se llama a `remove()` | Que quedan 8 unidades |

## Tests

```bash
# El test del antipatron: pasa, aunque la tienda cobra mal
vendor/bin/phpunit tests/16-testing/antipattern

# El test de la solucion
vendor/bin/phpunit tests/16-testing/solution

# Los tests de los tests
vendor/bin/phpunit tests/16-testing/WhatTheTestsSeeTest.php
```

## Demo

```bash
php examples/16-testing.php
```

## Antipatrones relacionados

- [05 - Error Handling](../05-error-handling/README.md)
- [09 - Maintainability](../09-maintainability/README.md)
