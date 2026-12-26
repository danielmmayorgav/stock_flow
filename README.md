# StockFlow — Inventario, ventas y pedidos para emprendimientos

Laravel 9 (API) + React 18 (Vite) + MySQL.

## Funcionalidades

| Módulo | Qué hace |
|---|---|
| **Tienda pública** (`/`) | Lista los productos activos con foto, detalle y precio. El cliente arma su carrito, indica nombre, teléfono y si quiere **domicilio** (con dirección) o **recoger en el local**, y es redirigido a WhatsApp con el pedido ya escrito. |
| **Productos** | Foto, detalle, precio de venta, costo, stock mínimo, categoría, activo/inactivo en la tienda. |
| **Inventario** | Kardex de movimientos: entradas (compras, que pueden registrarse como egreso), salidas (mermas), ajustes por conteo físico, ventas y anulaciones. |
| **Ventas diarias** | Registro de ventas por producto con medio de pago. Descuenta el stock automáticamente; anular una venta lo devuelve. |
| **Caja diaria** | Cálculo automático: ventas, unidades, costo de lo vendido, egresos, efectivo esperado y control de inventario por producto. Arqueo con efectivo contado y diferencia (sobrante/faltante). |
| **Egresos** | Gastos por categoría (arriendo, servicios, compra de inventario, etc.). |
| **Informe mensual** | Se genera automáticamente el día 1 de cada mes: ventas vs. egresos = ganancia del mes, ventas por día, por producto, egresos por categoría y medios de pago. Imprimible/PDF. |
| **Pedidos web** | Seguimiento de pedidos (pendiente → confirmado → entregado). Al entregarlo se registra como venta. |

**Ganancia del mes** = ventas − egresos. Además se muestra el *margen bruto* (ventas − costo de lo vendido)
como dato informativo. Si registras las compras de inventario como egreso, la ganancia neta ya las descuenta.

## Despliegue con Docker (recomendado)

Solo necesitas Docker con Docker Compose. No hace falta instalar PHP, Node ni MySQL.

```bash
cp .env.docker.example .env.docker
# 1) Genera la clave y pégala en APP_KEY de .env.docker
docker compose run --rm --no-deps app php artisan key:generate --show
# 2) Cambia las contraseñas de .env.docker (ADMIN_PASSWORD, DB_PASSWORD/MYSQL_PASSWORD, MYSQL_ROOT_PASSWORD)
# 3) Construye y levanta
docker compose up -d --build
```

- Tienda: http://localhost:8080 · Panel: http://localhost:8080/admin (usuario `ADMIN_EMAIL` / `ADMIN_PASSWORD`)
- Otro puerto: `APP_PORT=80 docker compose up -d`

| Servicio | Qué hace |
|---|---|
| `db` | MySQL 8 con volumen persistente `mysql` |
| `app` | PHP 8.1 + Apache. Al arrancar espera la BD, ejecuta migraciones y el seeder (idempotente) y sirve la tienda, el panel y la API |
| `scheduler` | Ejecuta `schedule:work`: cálculo diario de caja e informe mensual automático |
| `phpmyadmin` | Opcional: `docker compose --profile tools up -d` → http://localhost:8081 |

Las fotos de productos, la caché y los logs viven en el volumen `storage`; la base de datos en `mysql`.
Ambos sobreviven a reinicios y redespliegues.

Comandos útiles:

```bash
docker compose logs -f app                       # ver logs
docker compose exec app php artisan stockflow:daily       # cálculo del día a mano
docker compose exec app php artisan db:seed --class=DemoSeeder --force   # datos de ejemplo
git pull && docker compose up -d --build         # actualizar a una nueva versión
docker compose exec db sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" stock_flow' > respaldo.sql   # respaldo
docker compose down                              # detener (los datos se conservan)
```

> Para publicarlo en internet con HTTPS, pon delante un proxy inverso (Caddy, Nginx, Traefik o el del
> hosting) que apunte al puerto de `app`, y ajusta `APP_URL`.

## Arquitectura (POO)

```
app/
├── Enums/            Enum (abstracta) → PaymentMethod, MovementType, OrderStatus, DeliveryType
├── DTOs/             SaleData, SaleItemData, OrderData, InventoryMovementData (datos tipados entre capas)
├── Contracts/        Interfaces: ImageStorage, OrderChannel
├── Exceptions/Domain StockFlowException (abstracta) → InsufficientStock, ProductUnavailable, InvalidOrderState
├── Http/
│   ├── Requests/     Validación + construcción de DTOs (toDto())
│   ├── Resources/    PublicProductResource (oculta costo y stock al público)
│   └── Controllers/  Delgados: reciben el Request, delegan al servicio, responden
├── Models/           Entidades con comportamiento (Product::canApply, Order::ensureDeliverable,
│   └── Concerns/     DailyClosing::close…) y el trait HasDateRange
├── Services/
│   ├── Inventory/    InventoryService: único punto que modifica el stock (kardex)
│   ├── Sales/        SaleService
│   ├── Orders/       OrderService + WhatsAppOrderChannel (implementa OrderChannel)
│   ├── Products/     ProductService (usa ImageStorage)
│   ├── Reports/      SalesAnalytics, DailyClosingService, MonthlyReportService
│   └── Storage/      PublicDiskImageStorage (implementa ImageStorage)
└── Providers/AppServiceProvider   Interfaz → implementación (inyección de dependencias)
```

- **Encapsulamiento:** las reglas viven en el objeto dueño del dato (p. ej. un pedido sabe si puede entregarse).
- **Herencia:** `Enum` y `StockFlowException` son abstractas; las subclases solo declaran lo que cambia.
- **Polimorfismo / inversión de dependencias:** los servicios dependen de `OrderChannel` e `ImageStorage`, no de
  WhatsApp ni del disco. Para enviar pedidos por otro canal o guardar fotos en S3, se crea otra clase que
  implemente la interfaz y se cambia una línea en `AppServiceProvider` (ver `tests/Feature/OrderChannelTest.php`).
- **Responsabilidad única:** el antiguo servicio de reportes se dividió en analítica, caja diaria e informe mensual.

## Instalación local (sin Docker)

Requisitos: PHP 8.0+ (`pdo_mysql`, `fileinfo`, `gd`, `mbstring`, `openssl`), Composer 2, Node 18+, MySQL 8.

```bash
composer install
npm install
cp .env.example .env        # si aún no existe
php artisan key:generate
```

Crea la base de datos y ajusta credenciales en `.env`:

```sql
CREATE DATABASE stock_flow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```
DB_DATABASE=stock_flow
DB_USERNAME=root
DB_PASSWORD=tu_contraseña
APP_TIMEZONE=America/Bogota
```

```bash
php artisan migrate --seed          # crea tablas, usuario admin y configuración
php artisan db:seed --class=DemoSeeder   # (opcional) productos y ventas de ejemplo
php artisan storage:link            # para servir las fotos de productos
npm run build                       # compila React
php artisan serve
```

- Tienda: http://localhost:8000
- Panel: http://localhost:8000/admin — usuario `admin@stockflow.test` / contraseña `password`
  (**cámbiala** en Configuración).

En **Configuración** escribe el número de WhatsApp del negocio con indicativo de país (ej. `573001234567`),
la dirección para recoger y el nombre del emprendimiento.

Para desarrollo con recarga en caliente: `npm run dev` en una terminal y `php artisan serve` en otra.

## Tareas automáticas

| Comando | Cuándo | Qué hace |
|---|---|---|
| `stockflow:daily` | 23:55 todos los días | Calcula ventas, caja e inventario del día |
| (recalcular ayer) | 00:05 todos los días | Recalcula el día anterior por si hubo ventas tardías |
| `stockflow:monthly` | Día 1, 00:15 | Genera el informe del mes anterior |

Se pueden ejecutar a mano: `php artisan stockflow:daily 2026-12-01`, `php artisan stockflow:monthly 2026 11`.

Para que se ejecuten solas, el programador de Laravel debe correr cada minuto:

- **Linux / hosting**: cron `* * * * * cd /ruta/stock_flow && php artisan schedule:run >> /dev/null 2>&1`
- **Windows (Programador de tareas)**:
  ```powershell
  schtasks /create /tn "StockFlow Scheduler" /sc minute /mo 1 /tr "C:\PHP8\php.exe D:\PHP\stock_flow\artisan schedule:run"
  ```
- **Desarrollo**: `php artisan schedule:work`

El cálculo diario también se ejecuta cada vez que se abre la pantalla de Caja, y el informe del mes en curso se
recalcula al consultarlo, así que los datos están al día aunque el programador no esté activo.

## Pruebas

```bash
php artisan test
```

Usan SQLite en memoria (requiere la extensión `pdo_sqlite`).
