# Imagen de producción para Railway (también funciona en Render)
FROM php:8.2-cli

# Dependencias del sistema y extensiones de PHP (MySQL, zip, intl para fechas)
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip zip curl libzip-dev libicu-dev \
    && docker-php-ext-install pdo pdo_mysql zip intl bcmath \
    && rm -rf /var/lib/apt/lists/*

# Node.js 20 (solo para compilar los assets de Vite del panel web)
RUN curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y nodejs && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Límites de subida para imágenes (avatar en Cloudinary)
RUN printf "upload_max_filesize=8M\npost_max_size=10M\nmemory_limit=256M\n" > /usr/local/etc/php/conf.d/farmacia.ini

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --optimize-autoloader --no-interaction
RUN npm install --no-audit --no-fund && npm run build

RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 8080

# Railway asigna el puerto en la variable $PORT (ver deploy/start.sh):
# migraciones, enlace de storage, caché de configuración y servidor.
RUN sed -i 's/\r$//' deploy/start.sh && chmod +x deploy/start.sh
CMD ["sh", "deploy/start.sh"]
