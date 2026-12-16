# 18 - Team / Equipo

## El problema

Algunos problemas del codigo empiezan en la forma de trabajar del equipo: miedo, prisas o cosas que solo sabe una persona.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad | Estado |
|---|---|---|---|---|
| 101 | **Fear-Driven Development** | `NO TOCAR` y un `if` alrededor del fallo | 🟠 Alto | Implementado |
| 102 | Knowledge Silos | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | 🟠 Alto | Pendiente |
| 103 | Bus Factor One | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | 🔴 Critico | Pendiente |
| 104 | Tribal Knowledge Architecture | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | 🟠 Alto | Pendiente |
| 105 | Ticket-Driven Architecture | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | 🟡 Medio | Pendiente |
| 106 | Copy-Paste Onboarding | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | 🟡 Medio | Pendiente |

## 101. Fear-Driven Development

El ejemplo es el precio de los envios. La tarifa es 4 euros a la peninsula y 9 a las islas, mas 1 euro por cada kilo que pase de 10. `antipattern/LegacyShipping.php` cobra esos kilos dos veces a las islas, y en vez de arreglarla se le pone un parche fuera:

```php
$cost = $this->legacy->calc($kilos, $zone);

// Mejor un if aqui que tocar lo otro
if ($zone === 'islands' && $kilos > 10) {
    $cost -= 2;
}
```

### Por que es un problema

- **Nadie la toca**: el comentario dice `NO TOCAR`, pero no dice por que
- **El fallo sigue ahi**: las islas pagan dos veces los kilos de mas
- **El arreglo esta en otro sitio**: la caja corrige el error de otra clase
- **Solo vale para un caso**: con 12 kilos acierta; con 15 cobra 17 euros en vez de 14
- **Los demas no lo tienen**: las devoluciones usan la clase sin parche, y devuelven 2 euros de mas

## Solucion

Perder el miedo con tests, y despues arreglar el fallo en su sitio:

1. Un test apunta lo que la clase antigua hace hoy, errores incluidos (`LegacyShippingTest`)
2. `ShippingRates` escribe la tarifa con nombres claros
3. Otro test compara las dos clases con 40 paquetes: solo cambian los 10 que estaban mal
4. `Checkout` usa la nueva y pierde su parche
5. `Returns` devuelve lo que se pago, sin volver a calcular

```
src/18-team/solution/
├── ShippingRates.php  # La tarifa, en un solo sitio
├── Checkout.php       # Sin parche
└── Returns.php        # Devuelve lo que guarda el pedido
```

El arreglo y el parche no pueden convivir: con los dos, un paquete de 12 kilos a las islas pagaria 9 euros en vez de 11.

En un proyecto real, cuando nadie usa `LegacyShipping` se borra, junto con los tests que la miran. Aqui se queda para poder comparar.

### Comparativa

| Aspecto | Antes | Despues |
|---|---|---|
| 15 kilos a las islas | 17 euros | 14 euros |
| Devolver un envio de 11 euros | 13 euros | 11 euros |
| Donde se arregla el fallo | Fuera, con un `if` | En la tarifa |
| Cambiar la tarifa | Da miedo | Un test avisa |

## Tests

```bash
# La foto de la clase antigua
vendor/bin/phpunit tests/18-team/LegacyShippingTest.php

# Tests del antipatron (demuestran los problemas)
vendor/bin/phpunit tests/18-team/WorkaroundTest.php

# Tests de la solucion
vendor/bin/phpunit tests/18-team/ShippingRatesTest.php
```

## Demo

```bash
php examples/18-team.php
```

## Antipatrones relacionados

- [09 - Maintainability](../09-maintainability/README.md)
- [16 - Testing](../16-testing/README.md)
