#!/bin/bash

mkdir -p /var/www/html/storage/framework/{sessions,views,cache}
php /var/www/html/artisan storage:link
php /var/www/html/artisan optimize:clear
php /var/www/html/artisan filament:clear
php -r 'opcache_reset();'

# In development (set in docker-compose.yml) nothing is cached: the code changes
# all the time, and bootstrap/cache is shared with the tooling container via the
# mounted api folder. A cached config contains absolute paths of this container,
# so artisan commands in the tooling container would write to wrong paths and
# "php artisan test" would use this config instead of .env.testing.
if [ "${SKIP_ARTISAN_CACHE:-false}" != "true" ]; then
    php /var/www/html/artisan config:cache
    php /var/www/html/artisan route:cache
    php /var/www/html/artisan view:cache
    php /var/www/html/artisan event:cache
fi

# Only one container should migrate: the scheduler (docker-compose.prod.yml)
# shares the database with the api container and sets RUN_MIGRATIONS=false.
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    # Wait until db is online
    echo "Wait for DB to be ready"
    while ! nc -z "${DB_HOST:-database}" "${DB_PORT:-3306}"; do
        sleep 0.5
        echo "Wait 0.5 seconds"
    done
    echo "DB is ready"
    sleep 1
    php /var/www/html/artisan migrate --force --isolated
fi

# This script runs as root, so the caches created above (and files created on a
# mounted host directory) belong to root. php-fpm runs as ${USER_NAME} and needs
# to write logs, sessions, caches and compiled views.
chown -R "${USER_NAME}:${GROUP_NAME}" /var/www/html/storage /var/www/html/bootstrap/cache

exec "$@"
