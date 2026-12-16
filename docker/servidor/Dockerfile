# NODO 2 - SERVIDOR: PHP + Apache con la lógica de la aplicación (MVC)
FROM php:8.1-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && a2enmod headers \
    && rm -rf /var/lib/apt/lists/*

# Raíz web en public/ (único punto de entrada: index.php)
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && printf 'ServerName nodo2-servidor\nServerTokens Prod\nServerSignature Off\nHeader always set X-Nodo-Servidor "nodo2-servidor 192.168.100.20"\n' \
       > /etc/apache2/conf-enabled/nodo-servidor.conf

# Solo el código del servidor: los estáticos (assets) viven en el NODO 1
COPY config/      /var/www/html/config/
COPY models/      /var/www/html/models/
COPY controllers/ /var/www/html/controllers/
COPY views/       /var/www/html/views/
COPY public/index.php /var/www/html/public/index.php

RUN chown -R www-data:www-data /var/www/html
