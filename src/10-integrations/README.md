# 10 - Integrations / Integraciones y APIs

## El problema

Un servicio externo puede fallar. Volver a intentarlo ayuda si el fallo es breve, pero repetir sin pausa ni limite lo satura justo cuando intenta recuperarse.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad | Estado |
|---|---|---|---|---|
| 78 | **Retry Storm** | `while (true)` alrededor de una llamada externa | 🔴 Critico | Implementado |
| 79-81 | Resto del grupo | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | | Pendiente |

## 78. Retry Storm

El ejemplo es el cliente de una empresa de transporte: `antipattern/CarrierClient.php`.

```php
while (true) {
    try {
        return $this->api->price($postcode);
    } catch (CarrierError $error) {
        // Otra vez, sin esperar y sin mirar que ha fallado
    }
}
```

### Por que es un problema

- **Sin limite**: si el servicio no vuelve, el bucle no termina
- **Sin pausa**: 3000 llamadas en 30 segundos de caida, con respuestas de 10 ms
- **Cualquier error vale**: repite tambien un codigo postal mal escrito
- **Los reintentos se multiplican**: tres capas con tres intentos son 27 llamadas
- **Nadie aprende del fallo**: 20 pedidos hacen 540 llamadas a un servicio caido

## Solucion

```
src/10-integrations/solution/
├── Retry.php           # Cuatro intentos, con pausas cada vez mas largas
├── CircuitBreaker.php  # Tras cinco fallos, 30 segundos sin llamar
├── CircuitOpen.php     # Error cuando no se llama
└── CarrierClient.php   # Un solo sitio con reintentos
```

`CarrierSimulator` y `SimulatedClock` simulan el servicio y el reloj: los tests no usan la red ni esperan.

Antes de reintentar hay que comprobar que la operacion se puede repetir. Aqui la etiqueta se identifica por el pedido, asi que pedirla dos veces no crea otra.

### Comparativa

| Aspecto | Antes | Despues |
|---|---|---|
| Precio con 30 s de caida | 3000 llamadas | 4 y un error |
| Codigo postal mal escrito | Bucle sin fin | 1 llamada y un error |
| Enviar un pedido | 27 llamadas | 4 |
| Enviar 20 pedidos | 540 llamadas | 5, y quedan pendientes |
| Pausa entre intentos | Ninguna | Hasta 0,2, 0,4 y 0,8 s |

## Tests

```bash
# Tests del antipatron (demuestran los problemas)
vendor/bin/phpunit tests/10-integrations/CarrierClientTest.php

# Tests de la solucion
vendor/bin/phpunit tests/10-integrations/CarrierClientSolutionTest.php
```

## Demo

```bash
php examples/10-integrations.php
```

## Antipatrones relacionados

- [05 - Error Handling](../05-error-handling/README.md)
- [06 - Database Design](../06-database-design/README.md)
