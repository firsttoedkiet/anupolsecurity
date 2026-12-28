FROM php:8.3-fpm

# Install system dependencies
RUN apt-get update && apt-get install -y \
    build-essential \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    locales \
    zip \
    jpegoptim optipng pngquant gifsicle \
    vim \
    unzip \
    git \
    curl \
    wget \
    gnupg \
    ca-certificates \
    libonig-dev \
    libicu-dev \
    libxml2-dev \
    libzip-dev \
    libmagickwand-dev \
    fonts-liberation \
    libasound2 \
    libatk1.0-0 \
    libcups2 \
    libdbus-1-3 \
    libx11-xcb1 \
    libxcomposite1 \
    libxdamage1 \
    libxrandr2 \
    xdg-utils \
    libu2f-udev \
    libvulkan1 \
    libnss3 \
    libxss1 \
    libappindicator3-1 \
    libxshmfence1 \
    libgbm1 \
    libgtk-3-0 \
    libatk-bridge2.0-0 \
    libdrm2 \
    libnspr4 \
    --no-install-recommends \
 && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip intl \
    && pecl install imagick \
    && docker-php-ext-enable imagick

# -------------------------------
# Install Node.js 18 and npm
# -------------------------------
RUN curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get update && apt-get install -y nodejs \
    && npm install -g npm@latest

# Optional: install puppeteer dependencies (again just in case)
RUN apt-get install -y chromium

# Optional: install puppeteer browser instance (headless shell)
RUN npx puppeteer browsers install chrome

# Check versions
RUN node -v && npm -v && which chromium && chromium --version

# -------------------------------
# Setup App User & Permissions
# -------------------------------
RUN groupadd -g 1000 gotbalance_dev && useradd -u 1000 -g gotbalance_dev -m gotbalance_dev

WORKDIR /var/www/html

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/local/bin/composer

# PHP Configuration
COPY ./local.ini /usr/local/etc/php/conf.d/local.ini

# Application files
# COPY ../ /var/www/html/

# RUN cd /var/www/html && composer install --no-interaction --prefer-dist --optimize-autoloader

RUN chown -R www-data:www-data /var/www/html
# RUN chown -R www-data:www-data /varwww/html /var/www/html/storage /var/www/html/bootstrap/cache
# USER root
RUN set -e
# ensure dirs exist
RUN install -d -m 775 -o www-data -g www-data /var/www/html/storage \
                                  /var/www/html/storage/logs \
                                  /var/www/html/bootstrap/cache
# fix ownership recursively
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
# sane perms
RUN find /var/www/html/storage /var/www/html/bootstrap/cache -type d -exec chmod 775 {} \;
RUN find /var/www/html/storage /var/www/html/bootstrap/cache -type f -exec chmod 664 {} \;

# USER KTDplatform_dev
# USER www-data

USER gotbalance_dev

EXPOSE 9000