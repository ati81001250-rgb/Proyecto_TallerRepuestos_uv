# 1. Imagen base oficial: PHP 8.3 sobre servidor Apache
FROM php:8.3-apache

# 2. Habilita el módulo mod_rewrite de Apache (esencial para el enrutamiento de Laravel)
RUN a2enmod rewrite

# 3. Instala librerías nativas del sistema Linux y compila extensiones PHP requeridas
RUN apt-get update && apt-get install -y --no-install-recommends \
    libzip-dev \
    libicu-dev \
    zip \
    unzip \
    git \
    && docker-php-ext-configure intl \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        zip \
        intl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# 4. Inyecta el ejecutable binario de Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 5. Configura Apache apuntando DocumentRoot a taller-api/public y habilita .htaccess
ENV APACHE_DOCUMENT_ROOT=/var/www/html/taller-api/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/000-default.conf \
    && printf "<Directory /var/www/html/taller-api/public>\n\tOptions Indexes FollowSymLinks\n\tAllowOverride All\n\tRequire all granted\n</Directory>\n" > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

# 6. Define el directorio de trabajo dentro del contenedor
WORKDIR /var/www/html/taller-api