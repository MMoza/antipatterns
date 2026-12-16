# 15 - Deployment / Despliegue y entornos

## El problema

Publicar codigo y encender una funcion son dos cosas distintas. Si van juntas, cualquier cambio de opinion obliga a publicar otra vez.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad | Estado |
|---|---|---|---|---|
| 95 | **Feature Flags by Commenting Code** | `// $this->mailer->sendConfirmation(...)` | 🟡 Medio | Implementado |
| 93-94 | Resto del grupo | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | | Pendiente |

## 95. Feature Flags by Commenting Code

El ejemplo es una compra con tres funciones comentadas: `antipattern/Checkout.php`.

```php
// TODO: descomentar cuando el modulo de envios este listo
// $total += $this->carrier->price();
$carrier = $this->carrier->assign($order['id']);

// Desactivado temporalmente por un fallo
// $this->mailer->sendConfirmation($order['email']);
```

### Por que es un problema

- **Lo temporal se queda**: el correo se apago "temporalmente" y nadie lo ha vuelto a encender
- **A medias**: alguien quito el comentario de una linea y no de la otra, y el envio sale sin cobrarse
- **El comentario caduca**: `sendConfirmation()` ya no existe, y al descomentar la linea el programa falla
- **Hay que publicar**: encender, apagar o volver atras obliga a cambiar el codigo
- **Todo o nada**: no se puede probar el descuento con pocos clientes

## Solucion

Cada funcion tiene un nombre y se pregunta si esta encendida:

```php
if ($this->features->isOn(Feature::Shipping, $customerId)) {
    $total += $this->carrier->price();
    $carrier = $this->carrier->assign($order['id']);
}
```

```
src/15-deployment/solution/
├── Feature.php     # La lista de funciones y su fecha de borrado
├── Features.php    # Dice si una funcion esta encendida para un cliente
├── features.json   # El porcentaje de clientes que ve cada una
└── Checkout.php
```

`features.json` esta junto al codigo para que el ejemplo se entienda. En un proyecto real va en el servidor, fuera de lo que se publica.

### Comparativa

| Aspecto | Antes | Despues |
|---|---|---|
| Compra de 50 euros con envio | 50 euros | 55 euros |
| Correos de confirmacion | 0 | 1 por compra |
| Encender una funcion | Cambiar codigo y publicar | Cambiar un fichero |
| Probar con pocos clientes | No se puede | Un porcentaje |
| Saber que esta apagado | Leer todo el codigo | Un fichero |

## Tests

```bash
# Tests del antipatron (demuestran los problemas)
vendor/bin/phpunit tests/15-deployment/CheckoutTest.php

# Tests de la solucion
vendor/bin/phpunit tests/15-deployment/CheckoutSolutionTest.php
```

## Demo

```bash
php examples/15-deployment.php
```

## Antipatrones relacionados

- [09 - Maintainability](../09-maintainability/README.md)
- [05 - Error Handling](../05-error-handling/README.md)
