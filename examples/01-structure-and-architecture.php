#!/usr/bin/env php
<?php

require __DIR__ . '/../vendor/autoload.php';

use AntiPatterns\Common\Database;
use AntiPatterns\StructureAndArchitecture\antipattern\Billing\Invoice as HeavyInvoice;
use AntiPatterns\StructureAndArchitecture\antipattern\Catalog\Newsletter as LeakyNewsletter;
use AntiPatterns\StructureAndArchitecture\antipattern\Catalog\ProductCatalog as LeakyCatalog;
use AntiPatterns\StructureAndArchitecture\antipattern\GiftCards\GiftCardPayment as MixedPayment;
use AntiPatterns\StructureAndArchitecture\antipattern\OrderManager;
use AntiPatterns\StructureAndArchitecture\antipattern\Pricing\PriceFacade;
use AntiPatterns\StructureAndArchitecture\antipattern\Pricing\SummerSale;
use AntiPatterns\StructureAndArchitecture\antipattern\ReturnDesk as LongReturnDesk;
use AntiPatterns\StructureAndArchitecture\antipattern\Shopping\WishList as InheritedWishList;
use AntiPatterns\StructureAndArchitecture\antipattern\Warehouse\WarehouseClient as FixedWarehouseClient;
use AntiPatterns\StructureAndArchitecture\FileStorage;
use AntiPatterns\StructureAndArchitecture\Outbox;
use AntiPatterns\StructureAndArchitecture\Payments;
use AntiPatterns\StructureAndArchitecture\solution\Billing\InvoiceDesk;
use AntiPatterns\StructureAndArchitecture\solution\Catalog\DatabaseCatalog;
use AntiPatterns\StructureAndArchitecture\solution\Catalog\Newsletter;
use AntiPatterns\StructureAndArchitecture\Sender;
use AntiPatterns\StructureAndArchitecture\solution\Config;
use AntiPatterns\StructureAndArchitecture\solution\CreateOrderRequest;
use AntiPatterns\StructureAndArchitecture\solution\GiftCards\DatabaseGiftCards;
use AntiPatterns\StructureAndArchitecture\solution\GiftCards\GiftCardPayment;
use AntiPatterns\StructureAndArchitecture\solution\GiftCards\HtmlReceipts;
use AntiPatterns\StructureAndArchitecture\solution\OrderRepository;
use AntiPatterns\StructureAndArchitecture\solution\OrderService;
use AntiPatterns\StructureAndArchitecture\solution\Pricing\CustomerType;
use AntiPatterns\StructureAndArchitecture\solution\Pricing\PriceCalculator;
use AntiPatterns\StructureAndArchitecture\solution\PricingService;
use AntiPatterns\StructureAndArchitecture\solution\Returns\ReturnDesk;
use AntiPatterns\StructureAndArchitecture\solution\ShippingService;
use AntiPatterns\StructureAndArchitecture\solution\Shopping\WishList;
use AntiPatterns\StructureAndArchitecture\solution\ValueObjects\ProductId;
use AntiPatterns\StructureAndArchitecture\solution\Warehouse\WarehouseClient;
use AntiPatterns\StructureAndArchitecture\Stock;

echo "=== 01 - God Class: Antes y Despues ===\n\n";

// Setup database
Database::reset();
$db = Database::getInstance();
$db->exec("CREATE TABLE stores (id INTEGER PRIMARY KEY, name TEXT)");
$db->exec("CREATE TABLE products (id INTEGER PRIMARY KEY, store_id INTEGER, name TEXT, price REAL, stock INTEGER DEFAULT 0, reserved_stock INTEGER DEFAULT 0)");
$db->exec("CREATE TABLE orders (id INTEGER PRIMARY KEY AUTOINCREMENT, store_id INTEGER, product_id INTEGER, customer_name TEXT, customer_email TEXT, customer_phone TEXT, quantity INTEGER DEFAULT 1, unit_price REAL, subtotal REAL, discount REAL DEFAULT 0, tax REAL, total REAL, status INTEGER DEFAULT 1, is_vip INTEGER DEFAULT 0, cancellation_reason TEXT, refund_amount REAL DEFAULT 0, cancelled_at TEXT, created_at TEXT)");
$db->exec("CREATE TABLE shipments (id INTEGER PRIMARY KEY AUTOINCREMENT, store_id INTEGER, order_id INTEGER, shipping_type INTEGER DEFAULT 1, estimated_days INTEGER DEFAULT 5, shipping_cost REAL DEFAULT 0, status INTEGER DEFAULT 1, carrier TEXT, created_at TEXT)");
$db->exec("CREATE TABLE customers (id INTEGER PRIMARY KEY, name TEXT, email TEXT, phone TEXT, active INTEGER DEFAULT 1, merged_to INTEGER)");
$db->exec("INSERT INTO stores (id, name) VALUES (1, 'Test Store')");
$db->exec("INSERT INTO products (id, store_id, name, price, stock) VALUES (1, 1, 'Producto A', 100.0, 50)");
$db->exec("INSERT INTO products (id, store_id, name, price, stock) VALUES (2, 1, 'Producto B', 150.0, 30)");

echo "1. ANTE: God Class\n";
echo "   ----------------\n";
echo "   OrderManager: 1100+ lineas, 15+ responsabilidades\n";
echo "   Hereda de BaseManager (auth, templates, logging, config)\n";
echo "   Constructor hace 13 inicializaciones\n";
echo "   executeAction() con switch numerico\n\n";

$manager = new OrderManager(1);

echo "   Creando pedido via executeAction(4, ...):\n";
$result = $manager->executeAction(4, [
    'customer_name' => 'Cliente Prueba',
    'customer_email' => 'cliente@test.com',
    'customer_phone' => '+34 600 123 456',
    'product_id' => 1,
    'quantity' => 4,
]);

echo "   - Order ID: {$result['order_id']}\n";
echo "   - Total: {$result['total']}\n";
echo "   - Incluye HTML: " . (isset($result['html']) ? 'SI (no puedo evitarlo)' : 'NO') . "\n";
echo "   - Estado mutable: currentOrder->id = {$manager->getCurrentOrder()->id}\n";
echo "   - Problema: No puedo testear createOrder() sin toda la infraestructura\n\n";

echo "2. DESPUES: Servicios Separados\n";
echo "   ----------------------------\n";
echo "   OrderService: Solo ciclo de vida de pedidos\n";
echo "   PricingService: Calculo de precios, impuestos, descuentos\n";
echo "   ShippingService: Logica de envios\n";
echo "   OrderRepository: Acceso a datos con prepared statements\n";
echo "   Config: Configuracion externalizada\n\n";

$config = Config::default(storeId: 1);
$repository = new OrderRepository($db, 1);
$pricing = new PricingService($config);
$shipping = new ShippingService($db, $config, 1);
$service = new OrderService($repository, $pricing, $shipping);

echo "   Creando pedido via OrderService::createOrder():\n";
$result = $service->createOrder(new CreateOrderRequest(
    productId: new ProductId(1),
    customerName: 'Cliente Prueba',
    customerEmail: 'cliente@test.com',
    customerPhone: '+34 600 123 456',
    quantity: 4,
));

echo "   - Order ID: {$result->data->orderId->value}\n";
echo "   - Subtotal: {$result->data->pricing->subtotal->format()}\n";
echo "   - Descuento: {$result->data->pricing->discount->format()}\n";
echo "   - Impuestos: {$result->data->pricing->tax->format()}\n";
echo "   - Total: {$result->data->pricing->total->format()}\n";
echo "   - Es VIP: " . ($result->data->isVip ? 'SI' : 'NO') . "\n";
echo "   - Incluye HTML: NO (solo datos tipados)\n";
echo "   - Estado mutable: NO (todo inmutable)\n";
echo "   - Testeable: SI (cada servicio se testea aisladamente)\n\n";

echo "3. Comparativa de antipatrones resueltos\n";
echo "   -------------------------------------\n";
echo "   | Antipatron              | Antes         | Despues           |\n";
echo "   |-------------------------|---------------|-------------------|\n";
echo "   | God Class               | 1100+ lineas  | 4 servicios       |\n";
echo "   | God Method              | switch(15+)   | Metodos explicitos|\n";
echo "   | Inheritance Abuse       | BaseManager   | Composicion       |\n";
echo "   | Constructor Heavy       | 13 init       | 3-4 deps          |\n";
echo "   | High Cognitive Load     | 7+ a rastrear | SRP claro         |\n";
echo "   | Leaky Abstractions      | stdClass      | Typed objects     |\n";
echo "   | Hardcoded Infra         | Magic numbers | Config object     |\n";
echo "   | Infrastructure Leakage  | SQL inline    | Repository        |\n\n";

echo "4. God Method: las devoluciones\n";
echo "   ----------------------------\n";
foreach (['Antes, un metodo largo' => LongReturnDesk::class, 'Despues, en pasos' => ReturnDesk::class] as $name => $class) {
    echo "   $name\n";
    foreach (['2026-03-10' => 'a tiempo', '2026-04-10' => 'fuera de plazo'] as $today => $when) {
        Database::reset();
        $db = Database::getInstance();
        $db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, stock INTEGER)');
        $db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, product_id INTEGER, price REAL, quantity INTEGER, home_pickup INTEGER, delivered_at TEXT, status TEXT)');
        $db->exec('CREATE TABLE refunds (order_id INTEGER, amount REAL)');
        $db->exec('INSERT INTO products VALUES (1, 10)');
        $db->exec("INSERT INTO orders VALUES (1, 1, 45, 2, 1, '2026-03-01', 'delivered')");

        $message = (new $class($db, new Outbox()))->process(1, false, $today);
        $refund = $db->query('SELECT amount FROM refunds')->fetchColumn() ?: 0;
        $stock = $db->query('SELECT stock FROM products')->fetchColumn();
        echo "   - Devuelve 2 $when. Correo: \"$message\". Dinero: $refund. Stock: 10 -> $stock\n";
    }
}
echo "\n5. Inheritance Abuse: la lista de deseos\n";
echo "   ------------------------------------\n";
$stock = new Stock(['camara' => 1]);
(new InheritedWishList($stock, new Payments()))->add('camara', 300.0);
echo "   Antes, hereda del carrito. Apunto la ultima camara. Quedan: {$stock->available('camara')}\n";
$stock = new Stock(['camara' => 1]);
(new WishList())->add('camara', 300.0);
echo "   Despues, tiene su lista.   Apunto la ultima camara. Quedan: {$stock->available('camara')}\n";

echo "\n6. Constructor Heavy: las facturas\n";
echo "   ------------------------------\n";
Database::reset();
$db = Database::getInstance();
$db->exec('CREATE TABLE shop (name TEXT)');
$db->exec('CREATE TABLE counters (last_invoice INTEGER)');
$db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, price REAL, quantity INTEGER, tax INTEGER)');
$db->exec("INSERT INTO shop VALUES ('Mi tienda')");
$db->exec('INSERT INTO counters VALUES (40)');
$db->exec('INSERT INTO orders VALUES (1, 50, 2, 21), (2, 10, 1, 21), (3, 20, 1, 10)');
echo "   La ultima factura es la 40. Miro 3 totales y emito una.\n";
foreach ([1, 2, 3] as $id) {
    (new HeavyInvoice($id))->total();
}
echo '   Antes   -> ', (new HeavyInvoice(1))->text(), "\n";
$db->exec('UPDATE counters SET last_invoice = 40');
$desk = new InvoiceDesk($db);
foreach ([1, 2, 3] as $id) {
    $desk->findOrder($id)->total();
}
echo '   Despues -> ', $desk->issue(1)->text(), "\n";

echo "\n7. High Cognitive Load: un precio\n";
echo "   ------------------------------\n";
SummerSale::register();
echo '   Antes, siete archivos  -> ', (new PriceFacade())->price(100.0, 'gold'), " euros\n";
echo '   Despues, dos archivos  -> ', (new PriceCalculator(summerSale: true))->price(100.0, CustomerType::Gold), " euros\n";

echo "\n8. Leaky Abstractions: el catalogo\n";
echo "   -------------------------------\n";
Database::reset();
$db = Database::getInstance();
$db->exec('CREATE TABLE products (sku TEXT, name TEXT, prc_cents INTEGER, st INTEGER)');
$db->exec("INSERT INTO products VALUES ('A1', 'Taza', 1999, 1)");
echo '   Antes   -> ', (new LeakyNewsletter(new LeakyCatalog($db)))->offers()[0], "\n";
echo '   Despues -> ', (new Newsletter(new DatabaseCatalog($db)))->offers()[0], "\n";

echo "\n9. Hardcoded Infrastructure: el almacen\n";
echo "   ------------------------------------\n";
echo "   Envio un pedido de prueba y pido stock desde el portatil.\n";
$clients = [
    'Antes  ' => fn (Sender $sender) => new FixedWarehouseClient($sender),
    'Despues' => fn (Sender $sender) => new WarehouseClient($sender, 'http://localhost:8080', shopId: 2),
];
foreach ($clients as $name => $create) {
    $sender = new Sender();
    $client = $create($sender);
    $client->sendOrder(1);
    $client->askForStock('A1');
    echo "   $name -> ", implode(' y ', array_column($sender->requests, 'url')), "\n";
}

echo "\n10. Infrastructure Leakage: la tarjeta regalo\n";
echo "    -----------------------------------------\n";
Database::reset();
$db = Database::getInstance();
$db->exec('CREATE TABLE gift_cards (code TEXT, balance REAL, expires_at TEXT)');
$db->exec("INSERT INTO gift_cards VALUES ('VIEJA', 50, '2020-01-01')");
echo '    Pago con una tarjeta caducada. Antes   -> ', (new MixedPayment($db, new FileStorage()))->pay('VIEJA', 30.0), "\n";
$payment = new GiftCardPayment(new DatabaseGiftCards($db), new HtmlReceipts(new FileStorage()));
echo '                                   Despues -> ', $payment->pay('VIEJA', 30.0, new DateTimeImmutable('today')), "\n";

echo "\n=== Fin del demo ===\n";
