#!/bin/bash
set -e

# Run Laravel migrations (database is available at runtime)
php artisan migrate --force

# Start PHP-FPM
php-fpm --daemonize

# Start Nginx
nginx -c /etc/nginx/nginx.conf
