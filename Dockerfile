FROM php:8.3-cli

# Instalar dependencias del sistema, extensiones de PHP y Node.js
RUN apt-get update && apt-get install -y \
    git unzip libpq-dev libzip-dev curl \
    && docker-php-ext-install pdo pdo_mysql pdo_pgsql zip \
    && curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y nodejs

# Instalar Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

# Instalar dependencias de PHP y JS, y compilar el frontend (Vite)
RUN composer install --no-dev --optimize-autoloader
RUN npm install && npm run build

# Exponer el puerto que pide Render
EXPOSE 10000

# Levantar Laravel en el puerto de Render
CMD ["sh", "-c", "php artisan serve --host=0.0.0.0 --port=${PORT:-10000}"]