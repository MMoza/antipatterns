# 04 - Security / Seguridad

## El problema

Cuando un dato se pega dentro de una consulta SQL, la base de datos recibe un solo texto. No puede saber que parte escribio el programador y que parte escribio el cliente, asi que obedece a las dos.

## Antipatrones identificados

| # | Antipatron | Como se manifiesta | Severidad | Estado |
|---|---|---|---|---|
| 24 | **SQL Injection** | Variables dentro del texto de la consulta | 🔴 Critico | Implementado |
| 25-26 | Resto del grupo | Ver [ANTIPATRONES.md](../../ANTIPATRONES.md) | | Pendiente |

## 24. SQL Injection

El ejemplo son las consultas de una tienda: `antipattern/StoreQueries.php`.

```php
$sql = "SELECT id, name, price FROM products WHERE name LIKE '%$text%'";
```

### Por que es un problema

- **Errores sin mala intencion**: buscar `d'oliva` rompe la consulta
- **Datos ajenos**: el buscador de productos puede mostrar emails de clientes
- **Acceso sin contrasena**: el email puede anular el resto de la condicion
- **Falsa seguridad**: `addslashes()` no protege un numero, porque no lleva comillas
- **Cambios no permitidos**: un telefono puede convertir a un cliente en administrador

## Solucion

La consulta es fija y los datos viajan aparte, con `prepare()` y `execute()`.

```
src/04-security/solution/
├── ProductRepository.php   # Busqueda con parametros y orden controlado
├── ProductSort.php         # Lista cerrada de columnas para ordenar
├── CustomerRepository.php  # Acceso con password_verify() y cambio de telefono
└── OrderRepository.php     # Pedido con identificadores int
```

Un parametro solo sirve para valores. Los nombres de columnas o tablas se eligen de una lista escrita en el codigo.

### Comparativa

| Aspecto | Antes (`StoreQueries`) | Despues (repositorios) |
|---|---|---|
| Buscar `d'oliva` | Error de la base de datos | Encuentra el producto |
| Texto con SQL en el buscador | Muestra emails de clientes | No encuentra nada |
| Entrar sin contrasena | Se puede | Se rechaza |
| Orden desconocido | Se ejecuta | Se ordena por nombre |
| Telefono con SQL | Cambia otras columnas | Se guarda como texto |

## Tests

```bash
# Tests del antipatron (demuestran los problemas)
vendor/bin/phpunit tests/04-security/StoreQueriesTest.php

# Tests de la solucion
vendor/bin/phpunit tests/04-security/RepositoriesTest.php
```

## Demo

```bash
php examples/04-security.php
```

## Antipatrones relacionados

- [01 - God Class](../01-structure-and-architecture/README.md)
- [03 - Data Modeling](../03-data-modeling/README.md)
