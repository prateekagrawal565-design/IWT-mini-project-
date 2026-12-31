#!/bin/sh
set -e

# Listen on Railway's assigned $PORT (idempotent across container restarts!)
PORT="${PORT:-80}"
printf 'Listen %s\n' "${PORT}" > /etc/apache2/ports.conf
sed -i -E "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure only mpm_prefork is loaded (fixes AH00534 on Railway)
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
a2enmod mpm_prefork >/dev/null 2>&1 || true

# Keep storage writable in case a volume is mounted
mkdir -p /var/www/html/storage/invoices
chown -R www-data:www-data /var/www/html/storage || true

# Auto-initialize tables & sample products once if MySQL env vars are set
php /var/www/html/database/init.php || true

exec apache2-foreground
