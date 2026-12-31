#!/bin/sh
set -e

# Listen on Railway's assigned $PORT (defaults to 80 locally)
PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Keep storage writable in case a volume is mounted
mkdir -p /var/www/html/storage/invoices
chown -R www-data:www-data /var/www/html/storage || true

# Auto-initialize tables & sample products once if MySQL env vars are set
php /var/www/html/database/init.php || true

exec apache2-foreground
