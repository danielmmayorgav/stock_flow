#!/bin/sh
# Arranque del contenedor. CONTAINER_ROLE define qué hace al iniciar el servidor:
#   app        -> producción: espera la BD, cachea, migra, siembra y levanta Apache
#   scheduler  -> producción: programador de Laravel (cálculo diario e informe mensual)
#   dev        -> desarrollo: código montado desde el host, sin cachés
# Cualquier otro comando (composer, php artisan ..., php artisan test) se ejecuta tal cual,
# sin esperar la base de datos: docker compose run --rm app composer install
set -e

ROLE="${CONTAINER_ROLE:-app}"
cd /var/www/html

if [ "$1" != "apache2-foreground" ] && [ "$1" != "scheduler" ]; then
    exec "$@"
fi

wait_for_db() {
    echo "Esperando la base de datos ${DB_HOST}:${DB_PORT:-3306}..."
    i=0
    until php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); exit(0); } catch (Exception $e) { exit(1); }'; do
        i=$((i + 1))
        if [ "$i" -ge 60 ]; then echo "La base de datos no respondió a tiempo."; exit 1; fi
        sleep 2
    done
}

case "$ROLE" in
    dev)
        [ -f .env ] || cp .env.example .env
        [ -f vendor/autoload.php ] || composer install --no-interaction
        grep -q '^APP_KEY=base64:' .env || php artisan key:generate
        mkdir -p storage/app/public/products storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
        chmod -R a+rwX storage bootstrap/cache   # Apache (www-data) escribe en la carpeta montada
        wait_for_db
        php artisan optimize:clear >/dev/null
        php artisan migrate --force
        php artisan db:seed --force
        exec "$@"
        ;;

    app|scheduler)
        if [ -z "$APP_KEY" ]; then
            echo "ERROR: falta APP_KEY en .env.docker. Genérala con:"
            echo "  docker compose run --rm --no-deps app php artisan key:generate --show"
            exit 1
        fi
        wait_for_db
        php artisan config:cache
        if [ "$ROLE" = "scheduler" ]; then
            echo "Programador de tareas iniciado."
            exec su -s /bin/sh www-data -c "php artisan schedule:work"
        fi
        php artisan route:cache
        php artisan view:cache
        php artisan migrate --force
        php artisan db:seed --force   # idempotente: no pisa datos existentes
        chown -R www-data:www-data storage bootstrap/cache
        exec "$@"
        ;;
esac

exec "$@"
