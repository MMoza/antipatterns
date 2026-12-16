# 14 - Homemade Framework / Framework casero

## El problema

Un framework propio empieza como cuatro funciones utiles. Con los anos acumula reglas que no estan escritas en ningun sitio, y solo las conoce quien lleva tiempo en la empresa.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad | Estado |
|---|---|---|---|---|
| 91 | **Homemade Framework Syndrome** | `_orders` no pide usuario y `helper('...')` hace de todo | 🟠 Alto | Implementado |
| 92 | Copy-Paste Inheritance Framework | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | 🟡 Medio | Pendiente |

## 91. Homemade Framework Syndrome

El ejemplo son las acciones de los pedidos: `antipattern/App.php` y `antipattern/OrderModule.php`.

```php
if ($action[0] !== '_' && !self::helper('auth')) {
    return 'Acceso denegado';
}
```

### Por que es un problema

- **Reglas secretas**: un `_` al principio del nombre quita el control de acceso, y deja ver todos los pedidos
- **Cada uno a su manera**: el numero de pedido se llama `id`, `order_id` o `pedido`
- **Una funcion para todo**: `helper()` abre la base de datos, mira el usuario y cancela pedidos
- **Se equivoca en silencio**: al cancelar con `id` responde `OK` y no cancela nada
- **No se puede probar por partes**: todo depende de datos globales

## Solucion

No se cambia todo de golpe. Primero se saca el codigo de la tienda, y despues se mueven las acciones de una en una:

```
src/14-homemade-framework/solution/
├── Orders.php           # Los pedidos, sin saber que framework hay fuera
├── OrderController.php  # Traduce los nombres antiguos a un solo int
├── Routes.php           # Las acciones movidas, con su acceso
├── Route.php            # No se puede crear sin decir quien entra
├── Access.php
├── Response.php
├── NewApp.php           # Ocupa el sitio de un framework conocido
└── FrontDoor.php        # Reparte entre lo nuevo y lo antiguo
```

`NewApp` no es otro framework casero: ocupa el sitio de Symfony o Laravel porque este laboratorio no instala dependencias. Como `Orders` no sabe nada de el, cambiarlo no toca el codigo de la tienda.

`FrontDoor` es el patron Strangler Fig. La accion `etiqueta` sigue en el framework antiguo a proposito, para ver como conviven. Cuando la lista `PENDING` este vacia, se borra.

### Comparativa

| Aspecto | Antes | Despues |
|---|---|---|
| Ver `_orders` sin iniciar sesion | Los 3 pedidos | 401 |
| Nombres para el numero de pedido | 3 | 1 dentro del codigo |
| Cancelar con el nombre equivocado | `OK` y no cancela | Cancela, o da un error |
| Una accion mal escrita | Respuesta vacia | 404 |
| Probar la cancelacion | Framework, usuario y base de datos globales | Una base de datos |

## Tests

```bash
# Tests del antipatron (demuestran los problemas)
vendor/bin/phpunit tests/14-homemade-framework/AppTest.php

# Tests de la solucion
vendor/bin/phpunit tests/14-homemade-framework/FrontDoorTest.php
```

## Demo

```bash
php examples/14-homemade-framework.php
```

## Antipatrones relacionados

- [01 - Structure & Architecture](../01-structure-and-architecture/README.md)
- [02 - State & Coupling](../02-state-and-coupling/README.md)
