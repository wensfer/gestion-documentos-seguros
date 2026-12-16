#!/bin/sh
# Arranque del contenedor de la API. Los secretos llegan por variables de entorno
# (docker-compose lee el .env de la raíz, que nunca se versiona).
set -e

if [ -z "$APP_KEY" ]; then
  echo "Falta APP_KEY (genere una con: php artisan key:generate --show)" >&2
  exit 1
fi

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
  php artisan migrate --force
fi

if [ "${DEMO_SEED:-false}" = "true" ]; then
  php artisan db:seed --class=DemoSeeder --force
fi

php artisan config:cache
php artisan route:cache
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
