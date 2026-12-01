
# ==========================================
# TAHAP 1: BUILD FRONTEND LARAVEL (VITE)
# ==========================================
FROM node:24-alpine AS frontend

WORKDIR /app

# Salin konfigurasi dependency
COPY package.json package-lock.json ./

# Samakan versi npm dengan laptop
RUN npm install -g npm@11.6.2

# Install dependency frontend
RUN npm ci

# Salin file yang dibutuhkan Vite
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

# Build asset frontend
RUN npm run build


# ==========================================
# TAHAP 2: BUILD APLIKASI LARAVEL
# ==========================================
FROM php:8.4-apache

# Install dependency sistem dan ekstensi PHP
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    curl \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    libxml2-dev \
    libpq-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
       pdo \
       pdo_mysql \
       pdo_pgsql \
       mbstring \
       bcmath \
       gd \
       zip \
       intl \
       exif \
       opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Aktifkan mod_rewrite Apache
RUN a2enmod rewrite

# Atur document root ke folder public Laravel
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN sed -ri "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" \
    /etc/apache2/sites-available/*.conf \
    /etc/apache2/apache2.conf \
    /etc/apache2/conf-available/*.conf

WORKDIR /var/www/html

# Salin Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Salin file dependency Composer
COPY composer.json composer.lock ./

# Install dependency Laravel
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-scripts \
    --optimize-autoloader

# Salin seluruh source code Laravel
COPY . .

# Salin hasil build frontend Vite
COPY --from=frontend /app/public/build ./public/build

# Optimasi autoload Composer
RUN composer dump-autoload \
    --no-dev \
    --optimize \
    --no-scripts

# Jalankan Laravel package discovery
RUN php artisan package:discover --ansi

# Siapkan direktori Laravel
RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

# Port Apache
EXPOSE 80

# Jalankan Apache
CMD ["apache2-foreground"]
