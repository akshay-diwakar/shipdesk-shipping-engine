FROM php:8.2-cli

# 1. Install system tools & PHP MySQL extension
RUN apt-get update && apt-get install -y \
    git unzip libzip-dev \
    && docker-php-ext-install pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

# 2. Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# 3. Set working directory inside container
WORKDIR /var/www/html

# 4. Copy composer files first (caches dependency layer) & install without scripts
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# 5. Copy the rest of the application
COPY . .

# 6. Generate optimized autoloader, discover packages, and set permissions
RUN composer dump-autoload --optimize \
    && php artisan package:discover --ansi \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]