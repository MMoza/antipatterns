# 08 - Naming / Nombres

## El problema

Un nombre explica que hace el codigo en el sitio donde se usa. Un numero obliga a ir a buscarlo, y equivocarse de numero no da ningun error.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad | Estado |
|---|---|---|---|---|
| 74 | **Action Numbers Instead of Names** | `run(21, $data)` | 🟠 Alto | Implementado |
| 31, 66-77 | Resto del grupo | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | | Pendiente |

## 74. Action Numbers Instead of Names

El ejemplo son los botones de un pedido: `antipattern/OrderPanel.php` y `antipattern/ActionRunner.php`.

```php
// La factura es la accion 12. La 21 borra el pedido
public function sendInvoice(int $orderId): string
{
    $this->runner->run(21, ['id' => $orderId]);

    return 'Hecho';
}
```

### Por que es un problema

- **No se entiende**: para saber que hace el 12 hay que abrir otra clase
- **Los errores son validos**: 21 en lugar de 12 borra el pedido
- **Numeros repetidos**: PHP acepta dos `case 30` y solo ejecuta el primero
- **Numeros que no existen**: el 13 no hace nada y el boton dice "Hecho"
- **Registro inutil**: guarda "21", no que se borro un pedido

## Solucion

Dentro del codigo, cada accion es un metodo. Si la accion llega de fuera, se usa un `enum` con nombres.

```
src/08-naming/solution/
├── OrderService.php     # Un metodo por accion
├── OrderPanel.php       # Botones que llaman a cada metodo
├── OrderAction.php      # Nombres que se aceptan desde fuera
└── OrderController.php  # Pasa de un nombre a su metodo y lo registra
```

### Comparativa

| Aspecto | Antes | Despues |
|---|---|---|
| Enviar una factura | `run(21, [...])` | `sendInvoice($orderId)` |
| Equivocarse de accion | Borra el pedido | El error se ve al leer |
| Repetir un identificador | Solo funciona el primero | No compila |
| Una accion que no existe | "Hecho" | Error con el nombre |
| Registro al borrar | 21 | delete |

## Tests

```bash
# Tests del antipatron (demuestran los problemas)
vendor/bin/phpunit tests/08-naming/OrderPanelTest.php

# Tests de la solucion
vendor/bin/phpunit tests/08-naming/OrderControllerTest.php
```

## Demo

```bash
php examples/08-naming.php
```

## Antipatrones relacionados

- [01 - God Class](../01-structure-and-architecture/README.md)
- [09 - Maintainability](../09-maintainability/README.md)
