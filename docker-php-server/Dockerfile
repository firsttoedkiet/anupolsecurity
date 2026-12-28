FROM php:8.3-fpm

# Install system dependencies (+ mysql client for db:backup)
RUN apt-get update && apt-get install -y \
    default-mysql-client \
    procps \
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

# Node.js 20 (bundled npm — do not run npm@latest, needs Node 22+)
RUN curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get update && apt-get install -y nodejs \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

RUN node -v && npm -v

WORKDIR /var/www/html

COPY --from=composer:latest /usr/bin/composer /usr/local/bin/composer
COPY ./local.ini /usr/local/etc/php/conf.d/local.ini
# TOR SYS-19: php-fpm pool tuning (โหลดทีหลังสุด ชื่อ zz-*)
COPY ./zz-app-tuning.conf /usr/local/etc/php-fpm.d/zz-app-tuning.conf

RUN chown -R www-data:www-data /var/www/html

EXPOSE 9000

# Official php-fpm startup (must not use custom entrypoint)
ENTRYPOINT ["docker-php-entrypoint"]
CMD ["php-fpm"]
