#!/bin/bash

# Run Laravel scheduler loop in background
while true; do
    php artisan schedule:run --verbose --no-interaction >> /var/log/scheduler.log 2>&1
    sleep 60
done &

# Run the web server in foreground
exec php artisan serve --host=0.0.0.0 --port=8000
