#!/bin/sh
set -e

cd /var/www/html

# Cache configuration only when an app key exists, otherwise Laravel boots with an empty key.
if [ -n "$APP_KEY" ]; then
    php artisan config:cache
    php artisan route:cache
fi

# Migrate and fill the demo data on boot. Both steps are safe to repeat.
if [ -n "$DB_HOST" ] || [ "$DB_CONNECTION" = "sqlite" ]; then
    php artisan migrate --force
    php artisan db:seed --force
fi

exec apache2-foreground
