#!/bin/bash
set -e

# Start PHP-FPM
php-fpm --daemonize

# Start Nginx
nginx -c /etc/nginx/nginx.conf
