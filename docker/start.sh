#!/bin/bash

cd /var/www

# Ruta de la base SQLite: configurable vía DB_DATABASE (para poder montarla en un
# volumen persistente sin tapar database/migrations, que vive en la misma carpeta
# database/ dentro de la imagen). Si no se define, usa la ruta por defecto.
DB_PATH="${DB_DATABASE:-database/database.sqlite}"
mkdir -p "$(dirname "$DB_PATH")"
touch "$DB_PATH"

# APP_KEY se inyecta como variable de entorno (no hay .env en el contenedor),
# así que no se genera aquí: escribir en un .env inexistente solo produce errores.

# Claves de Passport (OAuth del conector MCP). Si vienen PASSPORT_PRIVATE_KEY y
# PASSPORT_PUBLIC_KEY como variables de entorno, Passport usa esas. Si no, se generan
# una vez en storage/; si storage/ no está en un volumen, cambian en cada despliegue y
# el conector pide volver a conectarse.
if [ -z "$PASSPORT_PRIVATE_KEY" ] && [ ! -f storage/oauth-private.key ]; then
    php artisan passport:keys --no-interaction
fi

# PHP-FPM corre como www-data; todo lo creado en este script corre como root
# y quedaría con el dueño equivocado si no se corrige antes de arrancar.
chown -R www-data:www-data /var/www/database /var/www/storage /var/www/bootstrap/cache

# Aplicar migraciones pendientes
php artisan migrate --force

# Limpiar y cachear configuración
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Iniciar PHP-FPM en segundo plano
php-fpm -D

# Iniciar Nginx
nginx -g "daemon off;"