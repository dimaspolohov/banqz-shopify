# FROM 8.1.31-fpm-bookworm
FROM 8.3.15-fpm-bookworm

# RUN apk add --no-cache nginx wget

# RUN mkdir -p /run/nginx

# COPY docker/nginx.conf /etc/nginx/nginx.conf

# RUN mkdir -p /app
# COPY . /app
# COPY ./src /app

# RUN sh -c "wget http://getcomposer.org/composer.phar && chmod a+x composer.phar && mv composer.phar /usr/local/bin/composer"
# RUN cd /app &&
#     /usr/local/bin/composer install --no-dev

# RUN chown -R www-data: /app

# CMD sh /app/docker/startup.sh

# # Dockerfile
# FROM php:8.0.2-fpm

# # Arguments defined in docker-compose.yml
# ARG user
# ARG uid

# # Install system dependencies
# RUN apt-get update && apt-get install -y \
#     git \
#     curl \
#     libpng-dev \
#     libonig-dev \
#     libxml2-dev \
#     zip \
#     unzip \
#     nodejs \
#     npm

# # Install additional dependencies for Shopify integration
# RUN apt-get install -y \
#     libssl-dev \
#     libzip-dev

# # Clear cache
# RUN apt-get clean && rm -rf /var/lib/apt/lists/*

# # Install PHP extensions
# RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip opcache

# # Configure PHP
# COPY docker-compose/php/custom.ini /usr/local/etc/php/conf.d/custom.ini

# # Install Node.js 16 for Vite compatibility
# RUN curl -fsSL https://deb.nodesource.com/setup_16.x | bash - &&
#     apt-get install -y nodejs

# # Get latest Composer
# COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# # Create system user to run Composer and Artisan Commands
# RUN useradd -G www-data,root -u $uid -d /home/$user $user
# RUN mkdir -p /home/$user/.composer &&
#     chown -R $user:$user /home/$user

# # Set working directory
# WORKDIR /var/www

# # Copy project files
# COPY . .

# # Install dependencies
# RUN composer install --no-interaction --no-scripts
# RUN npm install
# RUN npm run build

# USER $user
