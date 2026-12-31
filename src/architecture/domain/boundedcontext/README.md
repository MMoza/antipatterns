# Bounded Context

**Familia:** Arquitectura del dominio

## El problema que resuelve

En una tienda, "producto" no significa lo mismo para todos. Para el catalogo es un nombre
y un precio; para envios, un peso y si es fragil. Cuando un solo modelo intenta servir a
los dos, crece sin parar y cada cambio de uno puede romper al otro.

## La idea

Cada contexto tiene su propio modelo, y dentro de el cada palabra significa una sola cosa.

| Contexto | Clase | Que es un producto |
|---|---|---|
| Catalogo | `catalog\Product` | Lo que se vende: nombre y precio |
| Envios | `shipping\Product` | Lo que viaja: gramos y si es fragil |

Entre los dos solo viajan datos simples. `Catalog::orderLines()` publica ids y cantidades,
y `shipping\FromCatalog` los convierte en un `Parcel` con los productos de envios: es la
unica clase de envios que conoce el formato del catalogo.

```
catalog\Catalog  --[ids y cantidades]-->  shipping\FromCatalog  ->  shipping\Parcel
```

## Cuando usarlo

- Cuando la misma palabra significa cosas distintas para distintos equipos o partes.
- Cuando un modelo compartido no para de crecer y nadie se atreve a tocarlo.

## Cuando no

- En una aplicacion pequeña con un solo equipo y un vocabulario comun.
- Si las fronteras aun no estan claras: separarlas antes de tiempo cuesta mas que esperar.

## Tests

`tests/architecture/BoundedContextTest.php` comprueba:

- Un pedido pasa del catalogo a envios y se calcula su coste.
- Cambiar un precio no cambia lo que cuesta el envio.
- Cada contexto tiene su propio producto, con sus propios datos.
- Ningun contexto usa las clases del otro.

```bash
vendor/bin/phpunit tests/architecture
php examples/architecture-bounded-context.php
```
