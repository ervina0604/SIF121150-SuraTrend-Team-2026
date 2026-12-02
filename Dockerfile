
# ==========================================
# TAHAP 1: BUILD FRONTEND LARAVEL (VITE)
# ==========================================
FROM node:24-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json ./

RUN npm install -g npm@11.6.2 \
    && npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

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
    libsqlite3-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
       pdo \
       pdo_sqlite \
       sqlite3 \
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


# ==========================================
# KONFIGURASI APACHE
# ==========================================
RUN a2enmod rewrite

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN sed -ri "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" \
    /etc/apache2/sites-available/*.conf \
    /etc/apache2/apache2.conf \
    /etc/apache2/conf-available/*.conf


# ==========================================
# KONFIGURASI COMPOSER
# ==========================================
WORKDIR /var/www/html

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-scripts \
    --optimize-autoloader


# ==========================================
# SALIN SOURCE CODE LARAVEL
# ==========================================
COPY . .

COPY --from=frontend /app/public/build ./public/build


# ==========================================
# OPTIMASI LARAVEL
# ==========================================
RUN composer dump-autoload \
    --no-dev \
    --optimize \
    --no-scripts

RUN php artisan package:discover --ansi


# ==========================================
# PERSIAPAN DIREKTORI LARAVEL
# ==========================================
RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    storage/database \
    public/raw_images \
    public/storage \
    bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chown www-data:www-data public/raw_images public/storage


# ==========================================
# ENTRYPOINT DATABASE DAN STORAGE
# ==========================================
RUN cat > /usr/local/bin/docker-entrypoint.sh <<'EOF'
#!/bin/sh
set -e

DB_FILE="${DB_DATABASE:-/var/www/html/storage/database/database.sqlite}"

RAW_IMAGES="/var/www/html/public/raw_images"
PUBLIC_STORAGE="/var/www/html/public/storage"

echo "Memeriksa direktori penyimpanan SuraTrend..."

# Pastikan direktori tersedia
mkdir -p "$(dirname "$DB_FILE")"
mkdir -p "$RAW_IMAGES"
mkdir -p "$PUBLIC_STORAGE"

# Database harus sudah diimpor ke Docker Volume
if [ ! -s "$DB_FILE" ]; then
    echo "ERROR: Database SQLite belum tersedia."
    echo "Impor database ke Docker Volume terlebih dahulu."
    exit 1
fi

# Periksa validitas database SQLite
php -r '
$db = new PDO("sqlite:" . getenv("DB_DATABASE"));
$db->query("SELECT 1 FROM sqlite_master LIMIT 1");
'

# Pastikan tabel migrations tersedia
php -r '
$db = new PDO("sqlite:" . getenv("DB_DATABASE"));
$db->query("SELECT 1 FROM migrations LIMIT 1");
'

# Atur izin akses database SQLite
chown www-data:www-data "$(dirname "$DB_FILE")"
chmod 775 "$(dirname "$DB_FILE")"

chown www-data:www-data "$DB_FILE"
chmod 664 "$DB_FILE"

# Atur izin direktori Laravel
chown -R www-data:www-data \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache

# Atur kepemilikan direktori utama gambar
# Tidak melakukan chown rekursif terhadap seluruh file gambar
chown www-data:www-data "$RAW_IMAGES" "$PUBLIC_STORAGE"

echo "Database SQLite tersedia."
echo "Direktori gambar tersedia."
echo "SuraTrend siap dijalankan."

exec apache2-foreground
EOF

RUN chmod +x /usr/local/bin/docker-entrypoint.sh


# ==========================================
# PORT DAN ENTRYPOINT
# ==========================================
EXPOSE 80

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]