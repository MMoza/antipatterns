# Repository Pattern

**Familia:** Datos y persistencia

## El problema que resuelve

Cuando el codigo del negocio escribe consultas y lee columnas, cada regla depende de
como esta hecha la tabla. Cambiar de base de datos, o probar una regla sin ella, obliga
a tocar el negocio.

## La idea

Los pedidos se tratan como una coleccion de objetos: `OrderRepository` dice que se
puede pedir y guardar, y cada implementacion decide donde.

| Pieza | Su tarea |
|---|---|
| `Order` | El pedido con su regla: uno enviado no se puede cancelar |
| `OrderRepository` | La coleccion: `get()`, `save()` y `pendingFor()`. Solo objetos, nunca filas |
| `SqliteOrderRepository` | Guarda en SQLite y convierte filas en pedidos |
| `InMemoryOrderRepository` | Lo mismo en un array, para tests rapidos |
| `CancelOrder` | El caso de uso: pide, cancela y guarda. No sabe nada de SQL |

```
CancelOrder  ->  OrderRepository  <-  SqliteOrderRepository
                                  <-  InMemoryOrderRepository
```

## Cuando usarlo

- Cuando el negocio tiene reglas que no deberian depender de la base de datos.
- Cuando quieres probar los casos de uso sin base de datos.

## Cuando no

- Un CRUD sin reglas: el repositorio solo repetiria lo que ya hace la consulta.
- Para informes con consultas complejas: es mejor una consulta de lectura aparte, como
  propone CQRS.

## Tests

`tests/architecture/RepositoryPatternTest.php` comprueba:

- Los dos repositorios cumplen el mismo contrato.
- Cancelar funciona igual con cualquiera de los dos.
- La regla vive en el pedido, no en la base de datos.
- Solo el repositorio de SQLite conoce la base de datos.

```bash
vendor/bin/phpunit tests/architecture
php examples/architecture-repository.php
```
