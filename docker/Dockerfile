# <https://github.com/laravel/sail/blob/1.x/runtimes/8.4/Dockerfile>
# <https://github.com/bitnami/containers/blob/main/bitnami/laravel/11/debian-12/rootfs/opt/bitnami/scripts/laravel-env.sh>
# <https://github.com/Banqzinc/shopify-checkout/tree/docker-container>
# <https://github.com/harshalone/deploy-laravel-9-on-google-cloud-run/blob/main/Dockerfile>
# <https://stackoverflow.com/questions/21866477/nginx-use-environment-variables>
# <https://github.com/ravmesser/schooler/blob/b2f2fb4c43222bc346614787f33319f25181464a/docker/Dockerfile>

# docker build -t quidkey-shopify-backend -f ./docker/Dockerfile . --no-cache
# docker run --name quidkey-shopify-backend quidkey-shopify-backend --detach
# docker exec -it quidkey-shopify-backend sh

# FROM php:8.0.2-fpm-bookworm
# FROM php:8.1.31-fpm-bookworm
FROM php:8.3.15-fpm-bookworm

# Install dependencies
RUN apt-get update && apt-get install -y \
    curl \
    git \
    libonig-dev \
    libpng-dev \
    libssl-dev \
    libxml2-dev \
    libzip-dev \
    nginx \
    unzip \
    zip

# Install Node.js 18.x and npm for Laravel Mix
RUN curl -fsSL https://deb.nodesource.com/setup_18.x | bash - \
    && apt-get install -y nodejs \
    && npm install -g npm@10.8.2

RUN apt-get clean && rm -rf /var/lib/apt/lists/*

# # Install PHP extensions
# RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip opcache

# Get latest Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
RUN git config --global --add safe.directory /var/www/html

# Copy configuration
# COPY docker/nginx.conf /etc/nginx/nginx.conf
# COPY docker/php.ini /usr/local/etc/php/php.ini

# Set working directory
WORKDIR /var/www/html

# Copy project files
COPY . .

# Install Composer dependencies
RUN composer install --no-dev --no-interaction --no-progress && \
    composer dump-autoload --optimize --classmap-authoritative && \
    composer clear-cache

# Install NPM dependencies
RUN npm install && \
    npm run build

# Set permissions
RUN chown -R www-data:www-data /var/www/html
USER www-data

# CMD sh docker/startup.sh
