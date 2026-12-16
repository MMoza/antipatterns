# 09 - Maintainability / Codigo y mantenibilidad

## El problema

Un metodo con muchos parametros obliga a recordar el orden de todos. Quien lo llama solo ve una lista de valores, y si dos del mismo tipo estan cambiados no hay ningun error.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad | Estado |
|---|---|---|---|---|
| 34 | **Long Parameter List** | Un metodo con 18 parametros | 🟡 Medio | Implementado |
| 30, 32-33 | Resto del grupo | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | | Pendiente |

## 34. Long Parameter List

El ejemplo son los envios de una tienda: `antipattern/ShipmentService.php` y quien lo llama, `antipattern/OrderDesk.php`.

```php
$this->shipments->createShipment(
    $order['id'], 'Tienda Atlas', 'Calle Mayor 1', '28013', 'Madrid',
    $order['name'], $order['street'], $order['city'], $order['postal_code'], // cambiados
    $order['weight'], $order['width'], $order['height'], $order['length'],
    false, true // ¿urgente, seguro o regalo?
);
```

### Por que es un problema

- **Datos intercambiados**: hay ocho `string` seguidos y PHP no distingue uno de otro
- **Llamadas que no se entienden**: `false, true` no dice nada a quien lee
- **Relleno**: para usar el ultimo parametro hay que escribir todos los anteriores
- **Cambios en cadena**: un dato nuevo toca la firma, los metodos internos y todas las llamadas

## Solucion

Los datos que siempre viajan juntos se agrupan en una clase.

```
src/09-maintainability/solution/
├── Address.php          # Nombre, calle, codigo postal y ciudad
├── Parcel.php           # Peso y medidas
├── ShippingOptions.php  # Extras, todos opcionales
├── Shipment.php         # Todo lo necesario para un envio
├── ShipmentService.php  # Tres metodos con un solo parametro
└── OrderDesk.php        # Llamadas con argumentos con nombre
```

### Comparativa

| Aspecto | Antes | Despues |
|---|---|---|
| Parametros de `createShipment()` | 18 | 1 |
| Ciudad y codigo postal cambiados | Etiqueta mala y 4.95 en vez de 9.95 | Error al crear la direccion |
| Pedir papel de regalo | `false, true`: activa el seguro | `giftWrap: true` |
| Anadir una nota | Rellenar cuatro valores | `note: $note` |
| Un dato nuevo del paquete | Cambian las firmas y las llamadas | Cambia `Parcel` |

## Tests

```bash
# Tests del antipatron (demuestran los problemas)
vendor/bin/phpunit tests/09-maintainability/LongParameterListTest.php

# Tests de la solucion
vendor/bin/phpunit tests/09-maintainability/ShipmentTest.php
```

## Demo

```bash
php examples/09-maintainability.php
```

## Antipatrones relacionados

- [03 - Data Modeling](../03-data-modeling/README.md)
- [05 - Error Handling](../05-error-handling/README.md)
