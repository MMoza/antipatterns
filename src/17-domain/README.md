# 17 - Domain / Dominio y negocio

## El problema

Las decisiones del negocio acaban convertidas en numeros dentro de un `if`. El numero se queda, pero el motivo se pierde.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad | Estado |
|---|---|---|---|---|
| 99 | **Business Rules by Convention** | `if ($total > 5000)` y `customer_id === 42` | 🟠 Alto | Implementado |
| 100 | Zombie Features | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | 🟡 Medio | Pendiente |

## 99. Business Rules by Convention

El ejemplo son los descuentos de la tienda: `antipattern/Checkout.php` y `antipattern/Cart.php`.

```php
if ($total > 5000) {
    $total *= 0.95;
}

// Acordado por telefono
if ($order['customer_id'] === 42) {
    $total *= 0.9;
}
```

### Por que es un problema

- **Numeros sin nombre**: no se sabe por que es 5000 ni quien lo decidio
- **La misma regla, dos veces**: con un pedido de 5000 euros, el carrito promete 4750 y la caja cobra 5000
- **Tratos secretos**: el cliente 42 paga un 10 % menos, y solo se sabe leyendo el codigo
- **El total no se explica**: sale un numero, sin decir que descuentos lleva
- **Cambiarla es buscarla**: hay tres 5000 parecidos, y uno son gramos

## Solucion

Cada regla es una clase con su nombre, su motivo y quien la decide. `Pricing` es el unico sitio que calcula precios.

```
src/17-domain/solution/
├── DiscountRule.php        # Lo que tiene toda regla
├── LargeOrderDiscount.php  # Pedido grande
├── AgreementDiscount.php   # Acuerdo con un cliente
├── Pricing.php             # La lista de reglas y el calculo
├── Price.php               # El total y sus motivos
├── Cart.php
└── Checkout.php
```

Antes de unir las dos copias hay que preguntar cual es la buena. Aqui, la regla decidida es "desde 5000", como en el carrito: es un cambio a proposito en lo que cobra la caja.

### Comparativa

| Aspecto | Antes | Despues |
|---|---|---|
| Pedido de 5000 euros | 4750 en el carrito, 5000 en la caja | 4750 en los dos |
| Donde esta la regla | 2 sitios | 1 sitio |
| El descuento del cliente 42 | Escondido | En la lista de reglas |
| Explicar el total | Leer el codigo | `Pedido grande: -5 %` |
| Alguien cambia el limite | Nadie se entera | Un test se pone en rojo |

## Tests

```bash
# Tests del antipatron (demuestran los problemas)
vendor/bin/phpunit tests/17-domain/CheckoutTest.php

# Las reglas, escritas como ejemplos
vendor/bin/phpunit tests/17-domain/PricingTest.php
```

## Demo

```bash
php examples/17-domain.php
```

## Antipatrones relacionados

- [03 - Data Modeling](../03-data-modeling/README.md)
- [08 - Naming](../08-naming/README.md)
