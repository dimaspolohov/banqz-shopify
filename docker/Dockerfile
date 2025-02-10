# <https://github.com/laravel/sail/blob/1.x/runtimes/8.4/Dockerfile>
# <https://github.com/bitnami/containers/blob/main/bitnami/laravel/11/debian-12/rootfs/opt/bitnami/scripts/laravel-env.sh>
# <https://github.com/Banqzinc/shopify-checkout/tree/docker-container>
# <https://github.com/harshalone/deploy-laravel-9-on-google-cloud-run/blob/main/Dockerfile>
# <https://stackoverflow.com/questions/21866477/nginx-use-environment-variables>
# <https://github.com/ravmesser/schooler/blob/b2f2fb4c43222bc346614787f33319f25181464a/docker/Dockerfile>

# docker build -t quidkey-shopify-backend -f ./docker/Dockerfile . --no-cache
# docker run --name quidkey-shopify-backend quidkey-shopify-backend --detach
# docker exec -it quidkey-shopify-backend sh

# Build stage for Node.js
FROM node:18 AS node-builder
WORKDIR /vite
COPY package*.json .
COPY vite.config.js .
COPY resources resources
RUN npm install
RUN npm run build

# FROM php:8.0.2-fpm-bookworm
# FROM php:8.1.31-fpm-bookworm
FROM php:8.3.15-fpm-bookworm

# Install dependencies
RUN apt-get update && apt-get install -y \
    curl \
    default-mysql-client \
    git \
    libfreetype6-dev \
    libjpeg-dev \
    libonig-dev \
    libpng-dev \
    libssl-dev \
    libxml2-dev \
    libzip-dev \
    nginx \
    unzip \
    zip

RUN apt-get clean && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip opcache

# Get latest Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy project files
COPY . .
COPY .env.example .env
COPY docker/nginx.conf /etc/nginx/nginx.conf

# Install Composer dependencies
RUN composer install --no-dev --no-interaction --no-progress && \
    composer dump-autoload --optimize --classmap-authoritative && \
    composer clear-cache

# Copy Node.js build
COPY --from=node-builder /vite/public/build ./public/build

# Set permissions
RUN chown -R www-data:www-data .

# Nginx configuration
RUN rm -frv index.nginx-debian.html

# Laravel configuration
RUN php artisan key:generate
# RUN php artisan key:generate && \
# php artisan storage:link && \
# php artisan cache:clear && \
# php artisan view:clear && \
# php artisan route:clear && \
# php artisan config:clear && \
# php artisan optimize:clear

RUN chmod +x docker/start.sh

CMD ["docker/start.sh"]
