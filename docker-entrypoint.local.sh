#!/bin/bash
set -e

# Bootstrap .env
if [ ! -f .env ]; then
    cp .env.example .env
fi

# Install PHP dependencies if vendor is missing
if [ ! -d vendor ]; then
    composer install --no-interaction --prefer-dist
fi

# Generate app key if not set
php artisan key:generate --no-interaction --force 2>/dev/null || true

# Create SQLite database file if missing
touch database/database.sqlite

# Run migrations + seed
php artisan migrate --force
php artisan db:seed --force

# Build frontend assets if not already built
if [ ! -d public/build ]; then
    npm install --prefer-offline
    npm run build
fi

# Run Laravel scheduler loop in background
while true; do
    php artisan schedule:run --verbose --no-interaction >> /var/log/scheduler.log 2>&1
    sleep 60
done &

# Run the web server in foreground
exec php artisan serve --host=0.0.0.0 --port=8000
