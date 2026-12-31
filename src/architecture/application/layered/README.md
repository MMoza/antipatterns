# Layered Architecture (N-Tier)

**Familia:** Arquitectura de aplicaciones

## El problema que resuelve

Cuando el formulario, las reglas del pedido y el SQL estan en el mismo sitio, cualquier
cambio toca todo: cambiar una consulta puede romper una regla, y probar una regla obliga
a montar la web y la base de datos.

## La idea

El codigo se reparte en capas, y cada una solo usa la de debajo:

| Capa | Clase | Su tarea | No sabe nada de |
|---|---|---|---|
| Presentacion | `OrderController` | Traducir la peticion y la respuesta | Reglas ni SQL |
| Negocio | `OrderService` | Las reglas del pedido: cantidad, stock, total con IVA | Formularios ni SQL |
| Datos | `ProductTable`, `OrderTable` | Leer y guardar en la base de datos | Reglas ni formularios |

```
OrderController  ->  OrderService  ->  ProductTable / OrderTable  ->  SQLite
 (presentacion)        (negocio)              (datos)
```

## Cuando usarla

- Aplicaciones de gestion que van a crecer y las mantiene mas de una persona.
- Cuando quieres probar las reglas del negocio sin la web.

## Cuando no

- Un script pequeño o de un solo uso: las capas sobran.
- Cuando el negocio no debe depender de la base de datos: aqui la capa de negocio usa
  la de datos directamente. Hexagonal, Onion y Clean Architecture le dan la vuelta a esa
  dependencia.

## Tests

`tests/architecture/LayeredArchitectureTest.php` comprueba:

- Un pedido pasa por las tres capas y se guarda.
- Las reglas funcionan sin la capa de presentacion.
- La presentacion convierte un rechazo en una respuesta.
- Cada capa solo usa la de debajo.
- Solo la capa de datos conoce la base de datos.

```bash
vendor/bin/phpunit tests/architecture
php examples/architecture-layered.php
```
