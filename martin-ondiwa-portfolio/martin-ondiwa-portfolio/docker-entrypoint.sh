#!/bin/sh
set -e
# Listen on $PORT if the host provides one (Render, Railway, etc.)
if [ -n "$PORT" ] && [ "$PORT" != "80" ]; then
    sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
    sed -i "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf
fi
# Optional persistent disk: set PERSIST_DIR (e.g. /var/persist) to keep the
# database and uploads across redeploys.
if [ -n "$PERSIST_DIR" ]; then
    mkdir -p "$PERSIST_DIR/data" "$PERSIST_DIR/uploads/projects" "$PERSIST_DIR/uploads/site"
    cp -n /var/www/html/data/.htaccess "$PERSIST_DIR/data/" 2>/dev/null || true
    cp -n /var/www/html/uploads/.htaccess "$PERSIST_DIR/uploads/" 2>/dev/null || true
    rm -rf /var/www/html/data /var/www/html/uploads
    ln -s "$PERSIST_DIR/data" /var/www/html/data
    ln -s "$PERSIST_DIR/uploads" /var/www/html/uploads
    chown -R www-data:www-data "$PERSIST_DIR"
fi
exec docker-php-entrypoint "$@"
