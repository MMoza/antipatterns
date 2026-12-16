# 07 - Communication / Presentacion y comunicacion

## El problema

Cuando el HTML, las consultas y las reglas del negocio viven en el mismo metodo, no se puede usar una parte sin las demas. Cada pantalla nueva copia los calculos, y las copias acaban siendo distintas.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad | Estado |
|---|---|---|---|---|
| 35 | **Presentation Mixed with Domain** | Una pagina que consulta, calcula y guarda | 🟠 Alto | Implementado |
| 36-38 | Resto del grupo | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | | Pendiente |

## 35. Presentation Mixed with Domain

El ejemplo es la pagina de un pedido: `antipattern/OrderPage.php`.

```php
if ($total >= 50) {
    $html .= '<p>Envio gratis</p>';
} else {
    $total += 4.95;
    $html .= '<p>Envio: 4,95 euros</p>';
}
```

### Por que es un problema

- **Consultas entre etiquetas**: una mas por cada producto de la lista
- **Reglas escondidas**: para saber cuando el envio es gratis hay que leer el HTML
- **Mirar cambia los datos**: cada visita regala 10 puntos
- **Copias distintas**: la pagina dice 52,00 y el correo, 56,95
- **Sin reutilizacion**: la app busca el total en el HTML y lee 1.25 en lugar de 1250

## Solucion

Las reglas estan en `Order`. Las vistas solo lo muestran.

```
src/07-communication/solution/
├── Order.php            # Subtotal, envio y total
├── OrderLine.php        # Importe y descuento de cada producto
├── OrderRepository.php  # Consultas
├── OrderPageView.php    # HTML
├── OrderEmailView.php   # Texto del correo
├── OrderController.php  # Pagina, correo y app con el mismo pedido
└── PayOrder.php         # Puntos al pagar, una sola vez
```

Una vista puede tener condiciones, siempre que sean sobre como mostrar algo y no sobre cuanto cuesta.

### Comparativa

| Aspecto | Antes (`OrderPage`) | Despues |
|---|---|---|
| Total en la pagina y en el correo | 52,00 y 56,95 | 52,00 en los dos |
| Un sofa de 1250 en la app | 1.25 | 1250 |
| Puntos tras tres visitas | 30 | 10, al pagar |
| Probar una regla | Base de datos y HTML | Un objeto `Order` |
| Un formato nuevo | Copiar los calculos | Una vista nueva |

## Tests

```bash
# Tests del antipatron (demuestran los problemas)
vendor/bin/phpunit tests/07-communication/OrderPageTest.php

# Tests de la solucion
vendor/bin/phpunit tests/07-communication/OrderControllerTest.php
```

## Demo

```bash
php examples/07-communication.php
```

## Antipatrones relacionados

- [01 - God Class](../01-structure-and-architecture/README.md)
- [05 - Error Handling](../05-error-handling/README.md)
