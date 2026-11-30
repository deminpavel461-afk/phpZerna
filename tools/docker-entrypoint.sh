#!/bin/sh
set -eu

: "${ZERNA_STORAGE_DIR:?Set the persistent storage path}"
install -d -o www-data -g www-data -m 0700 "$ZERNA_STORAGE_DIR"
runuser -u www-data -- php /var/www/html/bin/setup.php --database-only

exec docker-php-entrypoint "$@"
