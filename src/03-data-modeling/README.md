# 03 - Data Modeling / Modelado de datos

## El problema

Cuando los conceptos del negocio se guardan como simples `int`, `string` o `float`, PHP no puede distinguirlos ni comprobarlos. Un pedido y un producto son dos numeros cualquiera, una fecha es un texto y un estado es un 3 que hay que recordar.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad | Estado |
|---|---|---|---|---|
| 17 | **Primitive Obsession** | IDs, fechas, estados y dinero como tipos basicos | 🟠 Alto | Implementado |
| 18-23 | Resto del grupo | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | | Pendiente |

## 17. Primitive Obsession

El ejemplo son las devoluciones de una tienda: `antipattern/ReturnManager.php`.

```php
// Tres int seguidos: si cambias el orden, PHP no se queja
public function requestReturn(int $orderId, int $productId, int $quantity, string $requestDate): array

$returns->requestReturn(12, 7, 1, '2026-04-05'); // devuelve el pedido de otra persona
$returns->isWithinDeadline('2026-03-20', '04/05/2026'); // ¿4 de mayo o 5 de abril?
$returns->changeStatus(1, 9); // el estado 9 no existe, pero se guarda
$returns->refund(7, 39.99);
$returns->refund(7, 19.99); // rechazado: 39.99 + 19.99 = 59.980000000000004
$returns->refundAsCourtesy(7, -10.0); // aqui nadie comprueba el importe
```

### Por que es un problema

- **Datos intercambiados**: un `int` sirve para cualquier ID, asi que el error no se ve
- **Fechas ambiguas**: `strtotime()` adivina el formato y a veces se equivoca
- **Estados imposibles**: cualquier numero vale, tambien los que no existen
- **Decimales inexactos**: las sumas con `float` fallan por una diferencia minima
- **Validacion repetida**: cada metodo comprueba por su cuenta, y alguno se olvida

## Solucion

Cada concepto tiene su propio tipo, con sus reglas dentro. Un valor incorrecto no llega a existir.

```
src/03-data-modeling/solution/
├── ValueObjects/
│   ├── OrderId.php        # Identificadores que no se pueden intercambiar
│   ├── ProductId.php
│   ├── ReturnId.php
│   ├── Money.php          # Centimos enteros, siempre mayor que cero
│   └── CalendarDate.php   # Solo AAAA-MM-DD y dias que existen
├── ReturnStatus.php       # Enum con nombres y cambios permitidos
└── ReturnService.php      # Solo reglas del negocio
```

No todo necesita un tipo: la cantidad sigue siendo un `int`, porque solo se usa y se comprueba en un sitio.

### Comparativa

| Aspecto | Antes (`ReturnManager`) | Despues (`ReturnService`) |
|---|---|---|
| Pedido y producto cambiados | Devuelve el pedido de otra persona | `TypeError` |
| Fecha `04/05/2026` | Se interpreta como 5 de abril | Se rechaza |
| Estado 9 | Se guarda | No se puede crear |
| Reembolsar 39.99 y 19.99 de 59.98 | El segundo se rechaza | Se aceptan los dos |
| Importe negativo | Depende del metodo | No se puede crear |

## Tests

```bash
# Tests del antipatron (demuestran los problemas)
vendor/bin/phpunit tests/03-data-modeling/ReturnManagerTest.php

# Tests de la solucion
vendor/bin/phpunit tests/03-data-modeling/ReturnServiceTest.php
vendor/bin/phpunit tests/03-data-modeling/ValueObjectsTest.php
```

## Demo

```bash
php examples/03-data-modeling.php
```

## Antipatrones relacionados

- [01 - God Class](../01-structure-and-architecture/README.md)
- [02 - State & Coupling](../02-state-and-coupling/README.md)
