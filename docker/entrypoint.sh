#!/usr/bin/env bash
set -e

# Obsługa dynamicznego portu (Render ustawia PORT, lokalny Docker Compose używa 80)
LISTEN_PORT="${PORT:-80}"
sed -ri "s/Listen [0-9]+/Listen ${LISTEN_PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${LISTEN_PORT}>/g" /etc/apache2/sites-available/*.conf

# Uprawnienia zapisu dla uploadu zdjęć produktów
mkdir -p /var/www/html/public/uploads/products
chown -R www-data:www-data /var/www/html/public/uploads

# Automatyczna inicjalizacja pustej bazy danych (idempotentna)
php /var/www/html/database/migrate.php || true

exec apache2-foreground
