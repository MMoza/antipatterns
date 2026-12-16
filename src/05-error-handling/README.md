# 05 - Error Handling / Manejo de errores

## El problema

Un `catch` vacio no arregla el error: solo lo esconde. El programa sigue como si nada, con datos que ya no son correctos, y el problema aparece mas tarde y lejos de su origen.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad | Estado |
|---|---|---|---|---|
| 27 | **Silent Catch** | Errores capturados sin avisar a nadie | 🟠 Alto | Implementado |
| 28-29 | Resto del grupo | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | | Pendiente |

## 27. Silent Catch

El ejemplo es el pago de un pedido: `antipattern/CheckoutProcessor.php`.

```php
try {
    $this->payments->charge($orderId, $total);
} catch (Exception $e) {
    // TODO: revisar
}

// El pedido se marca como pagado, se haya cobrado o no
```

### Por que es un problema

- **Resultados falsos**: un cupon caducado se convierte en un descuento de 0
- **Fallos del codigo escondidos**: `catch (Throwable)` convierte un `TypeError` en envio gratis
- **Datos incorrectos**: se vende un producto agotado
- **Dinero perdido**: el pedido queda pagado sin haber cobrado
- **Sin rastro**: un correo no llega y no hay forma de saberlo

## Solucion

Cada error llega a quien puede hacer algo con el.

```
src/05-error-handling/solution/
├── Exceptions/
│   ├── CheckoutException.php  # Problemas que se pueden contar al cliente
│   ├── InvalidCoupon.php
│   ├── OutOfStock.php
│   └── PaymentFailed.php      # Conserva el error original
├── CouponService.php
├── ShippingCalculator.php
├── Inventory.php
├── ConfirmationSender.php     # Registra el fallo y guarda el correo
├── CheckoutService.php        # Pasos de la compra
└── CheckoutController.php     # Unico sitio que decide que ve el cliente
```

Capturar no es malo. Un `catch` esta justificado si deshace algo, lo reintenta, lo registra o avisa.

### Comparativa

| Aspecto | Antes (`CheckoutProcessor`) | Despues (`CheckoutController`) |
|---|---|---|
| Cupon caducado | Cobra el precio completo | Avisa y no cobra |
| Falta el codigo postal | Envio gratis | Queda registrado y no cobra |
| Producto agotado | Se vende | Avisa y no cobra |
| Pago rechazado | Pedido pagado | Pedido sin pagar y stock devuelto |
| Correo caido | Se pierde | Se registra y se guarda para reenviarlo |

## Tests

```bash
# Tests del antipatron (demuestran los problemas)
vendor/bin/phpunit tests/05-error-handling/CheckoutProcessorTest.php

# Tests de la solucion
vendor/bin/phpunit tests/05-error-handling/CheckoutControllerTest.php
```

## Demo

```bash
php examples/05-error-handling.php
```

## Antipatrones relacionados

- [02 - State & Coupling](../02-state-and-coupling/README.md)
- [04 - Security](../04-security/README.md)
