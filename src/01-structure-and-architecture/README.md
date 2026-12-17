# 01 - Structure & Architecture / Estructura y Arquitectura

## El problema

Cuando la **estructura y arquitectura** de un codigo legacy viola los principios basicos de diseño, se crean problemas sistematicos que afectan a todo el codebase. Este grupo cubre los antipatrones estructurales mas comunes observados en codebases PHP legacy de e-commerce.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad |
|---|---|---|---|
| 1 | **God Class** | `OrderManager` con 15+ responsabilidades | 🔴 Critico |
| 2 | **God Method** | `ReturnDesk::process()`: 58 lineas que hacen cinco trabajos. Tambien `executeAction()`, con un switch de 15+ casos | 🔴 Critico |
| 3 | **Inheritance Abuse** | `WishList extends Cart`: hereda solo para reutilizar. Tambien `OrderManager extends BaseManager` | 🟠 Alto |
| 4 | **Constructor Heavy** | `new Invoice(1)` conecta, busca y gasta un numero de factura. Tambien el de `BaseManager` | 🟠 Alto |
| 5 | **High Cognitive Load** | Siete archivos para saber un precio. Tambien `createOrder()`, con 7+ cosas que rastrear | 🟠 Alto |
| 6 | **Leaky Abstractions** | Un catalogo que devuelve filas en centimos y pide SQL. Tambien los getters que exponen `stdClass` | 🟠 Alto |
| 7 | **Hardcoded Infrastructure** | Carpeta, base de datos, direccion e ID (`579314`) escritos en el codigo | 🟠 Alto |
| 8 | **Infrastructure Leakage** | Las reglas de una tarjeta regalo, dentro del SQL y mezcladas con HTML y archivos | 🟡 Medio |

### 1. God Class / Clase Dios

Una clase que hace **demasiadas cosas**, violando el Principio de Responsabilidad Unica (SRP).

```php
// OrderManager hace TODO:
// - Catalogo, pedidos, clientes, envios, devoluciones
// - Calculo de precios, impuestos, cupones
// - Renderizado HTML, emails, analytics
class OrderManager extends BaseManager { /* 1100+ lineas */ }
```

**Impacto:**
- Imposible de testear unitariamente
- Cualquier cambio tiene riesgo de romper funcionalidad no relacionada
- Merge conflicts constantes en equipo
- Onboarding de nuevos desarrolladores: semanas

### 2. God Method / Metodo Dios

Un metodo que contiene logica excesiva y demasiadas responsabilidades.

```php
// Switch numerico sin semantica - que hace la accion 147?
public function executeAction(int $action, array $requestData): mixed {
    switch ($action) {
        case 1: return $this->showCatalog($requestData);
        case 2: return $this->getOrders($requestData);
        // ... hasta case 9000
    }
}
```

**Impacto:**
- Dificultad extrema para añadir nuevas acciones
- El metodo se convierte en bottleneck para cualquier cambio

El ejemplo completo son las devoluciones de la tienda, en `antipattern/ReturnDesk.php`. Su metodo `process()` busca el pedido, decide si se acepta, calcula el dinero, guarda los cambios y avisa al cliente, todo mezclado:

- **Cinco `if`, uno dentro de otro**: para entender una linea hay que recordar todos los anteriores
- **Una variable que cambia de valor**: el correo promete 90 euros y se devuelven 84
- **Guarda antes de decidir**: una devolucion rechazada suma 2 productos al almacen
- **Cuesta probarlo**: para comprobar una resta hacen falta tablas, un pedido y un buzon

La solucion esta en `solution/Returns/`: `process()` solo cuenta los pasos, cada paso tiene su metodo y las cuentas estan en `Refund`, que se prueba sin base de datos.

| Aspecto | Antes | Despues |
|---|---|---|
| Lineas de `process()` | 58 | 19 |
| `if` anidados | 5 | 1 |
| El correo y la devolucion | 90 y 84 euros | 84 y 84 euros |
| Una devolucion rechazada | Suma stock | No cambia nada |

### 3. Inheritance Abuse / Abuso de Herencia

Uso de herencia para reutilizar codigo en lugar de para modelar relaciones "es-un".

```php
// BaseManager: DB, auth, templates, logging, config, translations, permissions
// OrderManager hereda TODO aunque solo necesita DB
class OrderManager extends BaseManager {
    public function __construct(int $storeId = 579314, array $config = []) {
        parent::__construct($config); // 8 cosas antes de empezar
        // 5 cosas mas...
    }
}
```

**Impacto:**
- Acoplamiento fuerte a la clase padre
- Imposible cambiar la implementacion base sin afectar a todos los hijos

El ejemplo completo es una lista de deseos, en `antipattern/Shopping/`. Hereda del carrito para no repetir `add()`, `remove()` y `products()`:

- **Recibe lo que no quiere**: una lista de deseos acepta cupones y tiene `checkout()`
- **Arrastra el comportamiento**: `add()` reserva stock, asi que apuntar un deseo deja el producto agotado
- **Anula lo heredado**: su `checkout()` lanza un error, y `AutoCheckout` deja carritos sin pagar
- **Pide dependencias que no usa**: para crearla hacen falta el stock y los cobros

La solucion esta en `solution/Shopping/`: lo comun pasa a `ProductList`, y tanto `Cart` como `WishList` **tienen** una lista en lugar de heredar.

| Aspecto | Antes | Despues |
|---|---|---|
| Relacion | `WishList` es un `Cart` | Los dos tienen una `ProductList` |
| Apuntar un deseo | Reserva stock | No toca el stock |
| Pagar una lista por error | Falla a mitad, con cobros hechos | PHP lo rechaza antes de cobrar |
| Crear una lista | Stock y cobros | Nada |

### 4. Constructor Heavy / Constructor Sobrecargado

El constructor realiza demasiada inicializacion y tiene efectos secundarios.

```php
// Parent::__construct() hace:
// 1. DB connection    2. Config desde BD    3. Auth check
// 4. User loading     5. Permissions         6. Environment detection
// 7. Translations     8. Session setup
// + Child constructor:
// 9. Store loading   10. State init         11. Tax rates
// 12. Config merge   13. More state init
```

**Impacto:**
- Imposible instanciar la clase sin un contexto completo
- Testing requiere mockear toda la cadena de inicializacion

El ejemplo completo son las facturas, en `antipattern/Billing/Invoice.php`. El constructor conecta, carga la tienda, gasta un numero y busca el pedido:

- **Crear el objeto ya cambia datos**: con la ultima factura en la 40, mirar tres totales hace que la siguiente sea la 44
- **No se ve lo que necesita**: pide un `int`, y por dentro usa una conexion global y tres tablas
- **Falla a medias**: si el pedido no existe no hay factura, pero el numero ya se ha gastado
- **Trabaja de mas**: son 12 consultas para ver 3 totales

La solucion esta en `solution/Billing/`: el constructor de `Invoice` solo guarda datos, `Order` sabe su total y `InvoiceDesk::issue()` emite la factura cuando se le pide.

| Aspecto | Antes | Despues |
|---|---|---|
| Mirar 3 totales | Gasta 3 numeros | No gasta ninguno |
| Consultas para 3 totales | 12 | 3 |
| Un pedido que no existe | Gasta un numero | No cambia nada |
| Lo que necesita | Escondido | En el constructor |

### 5. High Cognitive Load Architecture

La arquitectura requiere mantener demasiado contexto mental para entender el flujo.

Para entender `createOrder()` hay que rastrear:
1. El numero de accion en el switch
2. El metodo correspondiente
3. Las propiedades de estado que usa (`$this->currentOrder`, `$this->taxRates`)
4. Las dependencias heredadas (`$this->db`, `$this->config`)
5. Las queries SQL inline
6. Los efectos secundarios (crea shipment, envia email)
7. El HTML que renderiza

**Impacto:**
- Solo los desarrolladores mas veteranos pueden modificar codigo con confianza
- Bus factor = 1 o 2

El ejemplo completo es el precio de un producto, en `antipattern/Pricing/`. Son archivos pequenos y ordenados, pero hay que leer siete para saber cuanto paga un cliente Gold:

- **Saltos que no cuentan nada**: `PriceFacade` llama a `PriceManager`, que llama a otra clase
- **Nombres construidos con trozos**: si buscas `GoldPriceHandler`, parece que nadie la usa
- **De la madre a la hija y vuelta**: el descuento empieza en una clase, baja a otra y vuelve a subir
- **El numero esta lejos**: el 10 % vive en `Settings`, con una clave de texto
- **Un cambio desde fuera**: leyendo el calculo salen 90 euros, pero `SummerSale` escucha un evento y resta 5

La solucion esta en `solution/Pricing/`: `PriceCalculator` calcula el precio de arriba abajo en un metodo, y `CustomerType` da nombre a los tipos de cliente.

| Aspecto | Antes | Despues |
|---|---|---|
| Archivos para entender un precio | 7 | 2 |
| Buscar quien usa Gold | No sale nada | Salen todos los usos |
| El 10 % | En `Settings` | Junto al calculo |
| La oferta de verano | Escondida en un evento | Una linea del calculo |

Los precios no cambian: un test compara los dos caminos.

### 6. Leaky Abstractions / Abstracciones Permeables

Las abstracciones filtran detalles de implementacion que deberian estar ocultos.

```php
// Expone internals via getters
public function getCurrentOrder(): \stdClass { return $this->currentOrder; }
public function getCustomerData(): \stdClass { return $this->customerData; }

// SQL expuesto directamente en metodos de dominio
$query = "SELECT * FROM orders WHERE id = $orderId AND store_id = $this->storeId";
```

**Impacto:**
- Cambiar la implementacion interna requiere cambiar todos los consumidores
- No se puede refactorizar sin romper compatibilidad

El ejemplo completo es el catalogo de productos, en `antipattern/Catalog/`. `ProductCatalog` parece esconder la base de datos, pero quien lo usa tiene que conocerla:

- **Devuelve la fila tal cual**: `prc_cents` va en centimos y `st` es un codigo
- **Cada uno lo interpreta a su manera**: la pagina dice 19.99 euros y el boletin anuncia 1999
- **Para preguntar hay que escribir SQL**: `search('st = 1 AND prc_cents < 2000')`
- **Un cambio en la tabla llega a todos**: al renombrar la columna, la pagina ensena 0 euros
- **Los errores salen sin traducir**: la pagina captura `PDOException`

La solucion esta en `solution/Catalog/`: el catalogo es una interfaz que habla de productos y euros, y `DatabaseCatalog` es el unico que conoce la tabla.

| Aspecto | Antes | Despues |
|---|---|---|
| Precio de la taza | 19.99 y 1999 euros | 19.99 en los dos |
| Pedir ofertas | Con un trozo de SQL | `onSaleBelow(20)` |
| Cambiar una columna | Buscar en todo el codigo | Cambiar `DatabaseCatalog` |
| Usarlo sin base de datos | No se puede | `InMemoryCatalog` |

### 7. Hardcoded Infrastructure

Detalles de infraestructura (rutas, nombres de BD, IDs) hardcodeados en el codigo.

```php
$this->storeId = 579314;          // ID hardcodeado
$this->maxItems = 36;             // Magic number
case 9000:                        // Magic number para accion
if ($quantity >= 7) {             // Threshold hardcodeado
    $discount = $subtotal * 0.10; // Porcentaje hardcodeado
}
```

**Impacto:**
- Imposible desplegar en un entorno con estructura diferente
- Migracion de BD requiere buscar y reemplazar en todo el codigo

El ejemplo completo es la conexion con el almacen, en `antipattern/Warehouse/`:

- **Una carpeta que solo existe en el servidor**: en el portatil, la exportacion falla
- **El nombre de la base de datos en la consulta**: en pruebas se llama `shop_test`, y tampoco funciona
- **Un numero sin nombre**: `579314` es la primera tienda. Los pedidos de la segunda irian a su nombre
- **Una prueba llega al almacen de verdad**: la direccion es siempre la misma
- **La direccion esta copiada**: el almacen se mudo, y solo se cambio en uno de los dos sitios

La solucion esta en `solution/Warehouse/`: `Settings` reune los cuatro datos que cambian de una maquina a otra, y cada clase recibe solo los que necesita.

| Aspecto | Antes | Despues |
|---|---|---|
| Ejecutarlo en el portatil | Falla | Funciona |
| Enviar un pedido de prueba | Llega al almacen de verdad | Se queda en el portatil |
| El almacen se muda | Buscar las copias | Cambiar un ajuste |
| Abrir otra tienda | Cambiar el codigo | Cambiar un ajuste |
| Falta un dato | Se descubre al usarlo | Avisa al arrancar y dice cual |

### 8. Infrastructure Leakage

Detalles de infraestructura (SQL, templates) se filtran en la logica de negocio.

```php
// Logica de negocio con SQL inline
public function createOrder(array $request): array {
    // ... validacion, calculo ...
    $query = "INSERT INTO orders (...) VALUES (...)"; // SQL mezclado
    $this->db->exec($query);
    // ... mas logica ...
}
```

**Impacto:**
- La logica de dominio depende directamente de la implementacion de BD
- Cambiar de base de datos requiere reescribir toda la clase

El ejemplo completo es pagar con una tarjeta regalo, en `antipattern/GiftCards/GiftCardPayment.php`:

- **Una regla dentro del SQL**: la caducidad es un trozo de la consulta, con la fecha de la base de datos
- **Se pierde el motivo**: a quien tiene la tarjeta caducada le dice que no existe
- **Un fallo tecnico cambia el resultado**: si no se puede guardar el recibo, el cliente ve un error, pero el saldo ya ha bajado de 50 a 20 euros
- **El diseno y el cobro, juntos**: para cambiar el recibo hay que tocar el codigo que cobra
- **Cuesta probar una regla**: hacen falta una tabla, el almacenamiento y una fecha que no se puede elegir

La solucion esta en `solution/GiftCards/`: las reglas viven en `GiftCard`, sin infraestructura. Las tablas y los archivos quedan detras de las interfaces `GiftCards` y `Receipts`.

| Aspecto | Antes | Despues |
|---|---|---|
| Una tarjeta caducada | "no existe" | "esta caducada" |
| Falla el recibo | Error, y el saldo gastado | Pago hecho, recibo mas tarde |
| Probar la caducidad | Tabla, archivos y la fecha de hoy | Un objeto y la fecha que quieras |
| Cambiar el recibo | Tocar el codigo que cobra | Tocar `HtmlReceipts` |

En que se diferencia del #6: alli es el catalogo quien deja salir los detalles. Aqui son las reglas las que los llevan dentro.

## Por que es un problema

- **Imposible de testear unitariamente**: No puedes testear un metodo sin inicializar toda la clase y la BD
- **Cualquier cambio tiene riesgo**: Modificar facturacion puede romper envios
- **Merge conflicts constantes**: Todo el equipo edita el mismo archivo
- **Onboarding de semanas**: Solo los veteranos entienden el flujo completo
- **Efectos secundarios impredecibles**: Una "consulta" puede modificar datos

## Solucion

La solucion implica **extraer bounded contexts** a servicios separados con responsabilidades claras:

### Estructura de la solucion

```
src/01-structure-and-architecture/solution/
├── Config.php                    # Configuracion externalizada (replaces #7)
├── Result.php                    # Return type consistente (replaces mixed returns)
├── OrderStatus.php               # Enum para estados (replaces magic ints)
├── ValueObjects/
│   ├── Money.php                 # Dinero con precision (replaces float)
│   ├── OrderId.php               # IDs tipados (replaces raw int)
│   ├── ProductId.php             # IDs tipados
│   └── CustomerId.php            # IDs tipados
├── OrderRepository.php           # Data access (replaces #8, #6)
├── OrderService.php              # Order lifecycle only (replaces #1, #5)
├── PricingService.php            # Tax, discount, coupons (replaces #2)
├── ShippingService.php           # Shipping logic
├── Returns/
│   ├── ReturnDesk.php            # Devoluciones, paso a paso (replaces #2)
│   └── Refund.php                # Cuanto se devuelve
├── Shopping/                     # Composicion en vez de herencia (replaces #3)
│   ├── ProductList.php           # Lo comun
│   ├── Cart.php
│   ├── WishList.php
│   └── AutoCheckout.php
├── Billing/                      # Constructores que solo guardan (replaces #4)
│   ├── Order.php
│   ├── Invoice.php
│   └── InvoiceDesk.php           # Busca pedidos y emite facturas
├── Pricing/                      # Un calculo que se lee de arriba abajo (replaces #5)
│   ├── CustomerType.php
│   └── PriceCalculator.php
├── Catalog/                      # Los detalles, escondidos de verdad (replaces #6)
│   ├── Product.php
│   ├── ProductCatalog.php        # Interfaz
│   ├── DatabaseCatalog.php       # El unico que conoce la tabla
│   ├── InMemoryCatalog.php
│   ├── CatalogUnavailable.php
│   ├── ProductPage.php
│   └── Newsletter.php
├── Warehouse/                    # Ajustes fuera del codigo (replaces #7)
│   ├── Settings.php              # Lo que cambia de una maquina a otra
│   ├── OrderExport.php
│   └── WarehouseClient.php
├── GiftCards/                    # Las reglas, sin infraestructura (replaces #8)
│   ├── GiftCard.php              # Las reglas
│   ├── CardRejected.php
│   ├── GiftCards.php             # Interfaz
│   ├── Receipts.php              # Interfaz
│   ├── DatabaseGiftCards.php
│   ├── HtmlReceipts.php
│   └── GiftCardPayment.php       # Los pasos del pago
└── CustomerService.php           # Customer management
```

### Principios aplicados

| Principio | Antes | Despues |
|---|---|---|
| **SRP** | 1 clase, 15+ responsabilidades | 4 servicios, 1 responsabilidad cada uno |
| **DI** | Herencia + instanciacion interna | Inyeccion explicita por constructor |
| **Inmutabilidad** | `$this->currentOrder` mutable | Request/Response objects inmutables |
| **CQS** | Consultas con side effects | Separacion clara command/query |
| **Explicito** | Estado implicito compartido | Parametros explicitos |
| **Abstraccion** | SQL inline en dominio | Repository pattern |

### Comparativa

| Aspecto | Antes (God Class) | Despues (Servicios) |
|---|---|---|
| Lineas de codigo | 1100+ en un archivo | 80-150 por servicio |
| Responsabilidades | 15+ | 1 por servicio |
| Herencia | `extends BaseManager` (8 metodos heredados) | Composicion, sin herencia |
| Constructor | 13 inicializaciones | 3-4 dependencias explicitas |
| Testeabilidad | Requiere BD completa + contexto | Mockeable, aislable |
| Acoplamiento | Fuerte via estado compartido | Bajo via interfaces |
| Efectos secundarios | Ocultos y frecuentes | Explicitos y controlados |
| Return types | `mixed`, `array`, `string` (HTML) | `Result` consistente |
| IDs | `int` raw | `OrderId`, `ProductId` tipados |
| Dinero | `float` (precision issues) | `Money` value object |
| Estados | `int` magic (1, 2, 3...) | `OrderStatus` enum |
| Config | Hardcoded en constructor | `Config` object externalizado |
| SQL | Inline con interpolacion | Prepared statements en repository |

### Ejemplo de uso

```php
// ANTES: God Class
$manager = new OrderManager(579314, ['debug' => true]);
$result = $manager->executeAction(4, [
    'customer_name' => 'John',
    'product_id' => 1,
    'quantity' => 4,
]);
// $result['html'] contiene HTML renderizado
// $manager->getCurrentOrder() devuelve estado mutable

// DESPUES: Servicios
$config = Config::default(storeId: 1);
$repository = new OrderRepository($db, 1);
$pricing = new PricingService($config);
$shipping = new ShippingService($db, $config, 1);
$service = new OrderService($repository, $pricing, $shipping);

$result = $service->createOrder(new CreateOrderRequest(
    productId: new ProductId(1),
    customerName: 'John',
    quantity: 4,
));
// $result->data es OrderCreatedResponse con datos tipados
// Sin estado mutable, sin HTML, sin side effects ocultos
```

## Tests

```bash
# Tests del antipatron (demuestran los problemas)
vendor/bin/phpunit tests/01-structure-and-architecture/OrderManagerTest.php

# God Method: el metodo largo y el metodo en pasos
vendor/bin/phpunit tests/01-structure-and-architecture/ReturnDeskTest.php
vendor/bin/phpunit tests/01-structure-and-architecture/RefundTest.php

# Inheritance Abuse: la lista que hereda del carrito y la que no
vendor/bin/phpunit tests/01-structure-and-architecture/InheritedWishListTest.php
vendor/bin/phpunit tests/01-structure-and-architecture/WishListTest.php

# Constructor Heavy: la factura que hace de todo al crearse y la que no
vendor/bin/phpunit tests/01-structure-and-architecture/InvoiceTest.php

# High Cognitive Load: el mismo precio por siete archivos y por dos
vendor/bin/phpunit tests/01-structure-and-architecture/PriceTest.php

# Leaky Abstractions: el catalogo con los detalles a la vista y escondidos
vendor/bin/phpunit tests/01-structure-and-architecture/CatalogTest.php

# Hardcoded Infrastructure: los datos del servidor en el codigo y en los ajustes
vendor/bin/phpunit tests/01-structure-and-architecture/WarehouseTest.php

# Infrastructure Leakage: el pago mezclado y las reglas solas
vendor/bin/phpunit tests/01-structure-and-architecture/GiftCardPaymentTest.php
vendor/bin/phpunit tests/01-structure-and-architecture/GiftCardTest.php

# Tests de la solucion (demuestran el comportamiento correcto)
vendor/bin/phpunit tests/01-structure-and-architecture/OrderServiceTest.php
vendor/bin/phpunit tests/01-structure-and-architecture/PricingServiceTest.php
vendor/bin/phpunit tests/01-structure-and-architecture/MoneyTest.php

# Todos los tests del grupo
vendor/bin/phpunit tests/01-structure-and-architecture/
```

### Lo que demuestran los tests

**Antipattern tests:**
- No puedes testear un metodo en aislamiento
- El estado mutable causa dependencias entre tests
- Los efectos secundarios ocultos hacen los tests impredecibles
- `executeAction()` con numeros es confuso

**Solution tests:**
- Cada servicio es testeable independientemente
- `PricingService` no necesita base de datos
- `Money` value object evita problemas de precision
- No hay estado compartido entre operaciones
- Los return types son consistentes (`Result`)

## Antipatrones relacionados

- [02 - State & Coupling](../02-state-and-coupling/README.md)
- [03 - Data Modeling](../03-data-modeling/README.md)
- [04 - Security](../04-security/README.md)
- [05 - Error Handling](../05-error-handling/README.md)
- [07 - Communication](../07-communication/README.md)
- [08 - Naming](../08-naming/README.md)
