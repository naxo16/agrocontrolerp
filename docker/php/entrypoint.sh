#!/bin/sh
set -e

# 1. Asegurar instalación de dependencias Composer si la carpeta vendor no existe
if [ ! -f /var/www/html/vendor/autoload.php ]; then
    echo "==> Primera inicialización detectada: instalando dependencias de Composer..."
    cd /var/www/html && composer install --no-interaction --prefer-dist --optimize-autoloader
fi

# 2. Asegurar permisos correctos en directorios de escritura
mkdir -p /var/www/html/writable/cache /var/www/html/writable/logs /var/www/html/writable/session /var/www/html/writable/debugbar /var/www/html/writable/uploads
chown -R www-data:www-data /var/www/html/writable

# 3. Ejecutar comando principal del contenedor (php-fpm por defecto)
exec "$@"
