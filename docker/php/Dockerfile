FROM php:8.4-fpm-alpine

# Instalar dependencias del sistema y librerías C requeridas
RUN apk update && apk add --no-cache \
    postgresql-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    icu-dev \
    git \
    unzip \
    bash \
    curl

# Configurar e instalar extensiones de PHP para CodeIgniter 4 y PostgreSQL
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-configure intl \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_pgsql \
        pgsql \
        intl \
        gd \
        zip \
        opcache \
        bcmath

# Instalar Composer globalmente
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Configurar script de inicialización automática
COPY entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Configurar permisos para CodeIgniter 4
WORKDIR /var/www/html
RUN chown -R www-data:www-data /var/www/html

EXPOSE 9000
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
