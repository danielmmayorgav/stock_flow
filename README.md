# StockFlow — Inventario, ventas y pedidos para emprendimientos

Laravel 13 (API) + React 18 (Vite) + MySQL 8, sobre **PHP 8.4 en Docker**.

> La versión de PHP la define el `Dockerfile` (`ARG PHP_VERSION`), no la instalada en tu equipo.
> Composer, artisan, las pruebas y la aplicación se ejecutan siempre dentro de contenedores.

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
| `app` | PHP (versión del `Dockerfile`) + Apache. Al arrancar espera la BD, ejecuta migraciones y el seeder (idempotente) y sirve la tienda, el panel y la API |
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

## Desarrollo con Docker

No necesitas PHP, Composer, Node ni MySQL instalados: todo corre en contenedores con la versión de PHP del proyecto.

```powershell
.\dev.ps1 up        # app en http://localhost:8000, Vite (recarga en caliente) en :5173, MySQL en localhost:3317
```

El código se monta desde tu carpeta: los cambios en PHP y React se ven al recargar el navegador.
La primera vez crea `.env`, instala dependencias, genera la clave, migra y siembra datos base
(usuario `admin@stockflow.test` / `password`).

| Comando | Equivale a |
|---|---|
| `.\dev.ps1 artisan <comando>` | `php artisan …` dentro del contenedor |
| `.\dev.ps1 composer <comando>` | `composer …` con el PHP de Docker |
| `.\dev.ps1 npm <comando>` | `npm …` con el Node de Docker |
| `.\dev.ps1 test` | ejecuta las pruebas |
| `.\dev.ps1 demo` | carga productos y ventas de ejemplo |
| `.\dev.ps1 shell` / `logs` / `ps` / `down` | consola, logs, estado, detener |

Sin PowerShell: `docker compose -f compose.dev.yml up -d --build` y
`docker compose -f compose.dev.yml run --rm --no-deps app <comando>`.

### Cambiar la versión de PHP

Edita `ARG PHP_VERSION` en el `Dockerfile` (o exporta `PHP_VERSION=8.5` antes de `docker compose`),
reconstruye y vuelve a resolver dependencias con esa versión:

```powershell
.\dev.ps1 up
.\dev.ps1 composer update
.\dev.ps1 test
```

El mínimo lo marca `composer.json` (`"php": "^8.3"`, requisito de Laravel 13).

## Tareas automáticas

| Comando | Cuándo | Qué hace |
|---|---|---|
| `stockflow:daily` | 23:55 todos los días | Calcula ventas, caja e inventario del día |
| (recalcular ayer) | 00:05 todos los días | Recalcula el día anterior por si hubo ventas tardías |
| `stockflow:monthly` | Día 1, 00:15 | Genera el informe del mes anterior |

Se pueden ejecutar a mano: `stockflow:daily 2026-12-01`, `stockflow:monthly 2026 11` (con `.\dev.ps1 artisan` o `docker compose exec app php artisan`).

En producción las ejecuta el contenedor `scheduler`. En desarrollo puedes lanzarlas a mano con
`.\dev.ps1 artisan stockflow:daily`.

El cálculo diario también se ejecuta cada vez que se abre la pantalla de Caja, y el informe del mes en curso se
recalcula al consultarlo, así que los datos están al día aunque el programador no esté activo.

## Pruebas

```powershell
.\dev.ps1 test
```

Usan SQLite en memoria dentro del contenedor (nunca tocan la base de datos de desarrollo).
