# Laravel API — Categorías y Productos

API REST para la gestión de categorías y productos, construida con Laravel 12 y MySQL.

## Stack

- **PHP** 8.2 (XAMPP)
- **Laravel** 12.66 — el requisito de la prueba pide "Laravel 11 o superior"; se usa 12.x (la versión estable actual) porque cumple ese requisito sin forzar un downgrade que comprometa estabilidad o dependencias.
- **MySQL / MariaDB** (vía XAMPP)
- **Laravel Telescope** — monitoreo de requests/queries/jobs en desarrollo
- **Spatie Laravel Activitylog** — auditoría de creación/actualización/eliminación
- **L5-Swagger (darkaonline/l5-swagger)** — documentación OpenAPI

## Requisitos

- PHP >= 8.2 con extensiones: `pdo_mysql`, `mbstring`, `zip`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`
- Composer 2.x
- MySQL/MariaDB (XAMPP incluye ambos en `C:\xampp\mysql\bin\mysql.exe`)

## Instalación

```bash
composer install
```

## Configuración `.env`

Copiar `.env.example` a `.env` (si no existe) y generar la clave de aplicación:

```bash
cp .env.example .env
php artisan key:generate
```

Variables de base de datos (XAMPP por defecto: usuario `root` sin contraseña):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel_api
DB_USERNAME=root
DB_PASSWORD=
```

## MySQL / XAMPP

1. Abrir **XAMPP Control Panel** (`C:\xampp\xampp-control.exe`).
2. Iniciar el servicio **MySQL** con el botón "Start".
3. Verificar que el puerto 3306 esté escuchando.
4. Crear la base de datos (si no existe):

```bash
"C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -P 3306 -u root -e "CREATE DATABASE IF NOT EXISTS laravel_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

> Nota: si tu instalación de XAMPP tiene contraseña de `root`, actualiza `DB_PASSWORD` en `.env` acorde.

## APP_DEBUG

`APP_DEBUG=true` (valor de `.env.example`) es **solo para desarrollo local**: con él, cualquier error no controlado devuelve la traza completa (archivo, línea, stack) en la respuesta JSON, lo cual es útil para depurar pero filtra información interna si el API queda expuesto. En cualquier entorno que no sea local/testing, `APP_DEBUG` debe ser `false` — en ese caso el manejo de excepciones (`bootstrap/app.php`) devuelve siempre `{"success": false, "message": "Server error", "errors": null}` con status `500`, sin detalles internos.

## Migraciones

```bash
php artisan migrate
```

### Estrategia de eliminación de categorías

`products.category_id` es una foreign key con `restrictOnDelete()`: la base de datos rechaza a nivel de esquema el borrado de una categoría con productos asociados. Además, `CategoryService::delete()` valida esto explícitamente antes de intentar el borrado y responde `409 Conflict` con un mensaje claro, en vez de dejar que el error SQL genérico llegue al cliente. Así se garantiza que **no existan productos huérfanos**.

## Seeders

```bash
php artisan db:seed
```

O migraciones + seeders desde cero:

```bash
php artisan migrate:fresh --seed
```

Esto crea 1 usuario de prueba, 5 categorías y 20 productos distribuidos entre ellas.

## Ejecución

```bash
php artisan serve
```

La API queda disponible en `http://127.0.0.1:8000`.

## API

Formato de respuesta estándar:

**Éxito**
```json
{ "success": true, "message": "...", "data": {} }
```

**Error**
```json
{ "success": false, "message": "...", "errors": {} }
```

### Endpoints

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/api/categories` | Listar categorías |
| POST | `/api/categories` | Crear categoría |
| GET | `/api/categories/{id}` | Ver categoría |
| PUT/PATCH | `/api/categories/{id}` | Actualizar categoría |
| DELETE | `/api/categories/{id}` | Eliminar categoría (409 si tiene productos) |
| GET | `/api/products` | Listar productos (paginado) |
| GET | `/api/products/stats` | Estadísticas agregadas de productos/categorías |
| POST | `/api/products` | Crear producto |
| GET | `/api/products/{id}` | Ver producto |
| PUT/PATCH | `/api/products/{id}` | Actualizar producto |
| DELETE | `/api/products/{id}` | Eliminar producto |

### `GET /api/products/stats`

Devuelve contadores agregados (usados por el dashboard del frontend) calculados en SQL, sin necesidad de paginar todos los productos desde el cliente.

**Parámetros (query string)**

| Parámetro | Tipo | Requerido | Descripción |
|---|---|---|---|
| `low_stock_threshold` | integer | No (default `10`) | Umbral usado para calcular `low_stock_products`: se listan los productos con `stock` menor a este valor. Si se envía un valor no entero (`abc`, `1.5`, `xyz123`), la petición responde `422` con el envelope de error estándar. |

**Respuesta (200)**

```json
{
  "success": true,
  "message": "Product statistics retrieved successfully",
  "data": {
    "total_products": 20,
    "total_categories": 5,
    "total_stock": 5978,
    "low_stock_threshold": 10,
    "low_stock_products": [
      { "id": 5, "name": "Wireless Mouse", "stock": 3 }
    ]
  }
}
```

Ejemplo: `GET /api/products/stats?low_stock_threshold=15`.

## Swagger

Documentación interactiva disponible en:

```
http://127.0.0.1:8000/api/docs
```

Regenerar tras cambios en las anotaciones de los controllers:

```bash
php artisan l5-swagger:generate
```

## Telescope

Panel de monitoreo (requests, queries, jobs, excepciones) disponible en desarrollo:

```
http://127.0.0.1:8000/telescope
```

Es una **herramienta de desarrollo/observabilidad**, no un feature de producto: sirve para inspeccionar queries SQL, requests, jobs y excepciones mientras se desarrolla. No debe quedar accesible en producción — recomendación:

- Poner `TELESCOPE_ENABLED=false` en el `.env` de cualquier entorno que no sea local, o
- Si se necesita en un entorno compartido, restringir el acceso vía el gate `viewTelescope` en `TelescopeServiceProvider::gate()` (hoy no autoriza a nadie fuera de `local`, por diseño — no se agregó autenticación adicional porque esta prueba no la requiere).

## Activity Log

`Category` y `Product` usan el trait `LogsActivity` (Spatie Activitylog): cada `create`, `update` y `delete` queda registrado en la tabla `activity_log`, con `logOnlyDirty()` (solo se guardan los campos que realmente cambiaron) y `subject_type`/`subject_id` para identificar el modelo y registro afectado. No hay un endpoint que exponga estos logs — no lo pide el enunciado — pero la auditoría queda disponible para consulta directa en base de datos o vía Tinker:

```bash
php artisan tinker --execute="dd(\Spatie\Activitylog\Models\Activity::latest()->take(5)->get());"
```

## Estructura

```
app/
├── Http/
│   ├── Controllers/Api/   # CategoryController, ProductController
│   ├── Requests/          # Store/Update Form Requests
│   └── Resources/         # CategoryResource, ProductResource
├── Models/                # Category, Product
├── Services/              # CategoryService, ProductService
└── Support/                # ApiResponse (envelope estándar)

database/
├── migrations/
├── factories/
└── seeders/

routes/
└── api.php

tests/
└── Feature/Api/           # CategoryApiTest, ProductApiTest
```

## Pruebas

```bash
php artisan test
```

Los tests usan SQLite en memoria (configurado en `phpunit.xml`), independiente de la base de datos MySQL de desarrollo.
