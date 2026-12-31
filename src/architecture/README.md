# Arquitectura

Patrones de arquitectura con el mismo dominio que los antipatrones: una tienda con
pedidos. Cada patron tiene su carpeta, sus tests en `tests/architecture/` y su demo en
`examples/`.

Se explican paso a paso en [Code Atlas](https://www.codeatlas.es), en el apartado de
Arquitectura.

| Familia | Carpeta | Patrones con ejemplo |
|---|---|---|
| Arquitectura de aplicaciones | `application/` | [Layered Architecture](application/layered/README.md) |
| Arquitectura del dominio | `domain/` | [Bounded Context](domain/boundedcontext/README.md) |
| Datos y persistencia | `data/` | [Repository Pattern](data/repository/README.md) |
| Sistemas distribuidos | `distributed/` | |
| Integracion y comunicacion | `integration/` | |

## Convenciones

- Namespace: `AntiPatterns\Architecture\{familia}\{patron}\...`, en minusculas como
  `antipattern` y `solution`.
- Cada patron es un ejemplo que funciona, no un antes y despues.
- Los tests comprueban tambien la forma: que cada parte solo use lo que le toca.
