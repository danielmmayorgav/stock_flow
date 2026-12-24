#!/bin/sh
# Arranque del contenedor. CONTAINER_ROLE define qué hace:
#   app        -> espera la BD, migra, siembra datos base y levanta Apache (por defecto)
#   scheduler  -> ejecuta el programador de Laravel (cálculo diario e informe mensual)
set -e

ROLE="${CONTAINER_ROLE:-app}"
cd /var/www/html

if [ -z "$APP_KEY" ]; then
    echo "ERROR: falta APP_KEY en .env.docker. Genérala con:"
    echo "  docker compose run --rm --no-deps app php artisan key:generate --show"
    exit 1
fi

echo "Esperando la base de datos ${DB_HOST}:${DB_PORT:-3306}..."
i=0
until php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); exit(0); } catch (Exception $e) { exit(1); }'; do
    i=$((i + 1))
    if [ "$i" -ge 60 ]; then echo "La base de datos no respondió a tiempo."; exit 1; fi
    sleep 2
done

# Caché de configuración con las variables de entorno del contenedor (local a cada contenedor)
php artisan config:cache

if [ "$ROLE" = "app" ]; then
    php artisan route:cache
    php artisan view:cache
    php artisan storage:link --force >/dev/null 2>&1 || true
    php artisan migrate --force
    php artisan db:seed --force   # idempotente: no pisa datos existentes
    chown -R www-data:www-data storage bootstrap/cache
    exec "$@"
fi

if [ "$ROLE" = "scheduler" ]; then
    echo "Programador de tareas iniciado."
    exec su -s /bin/sh www-data -c "php artisan schedule:work"
fi

exec "$@"
