#!/bin/sh
set -eu

: "${ZERNA_STORAGE_DIR:?Set the persistent storage path}"
install -d -o www-data -g www-data -m 0700 "$ZERNA_STORAGE_DIR"
runuser -u www-data -- php /var/www/html/bin/setup.php --prepare-storage

if [ "${1:-}" = apache2-foreground ]; then
    (
        while :; do
            if ! runuser -u www-data -- php /var/www/html/bin/purge-orders.php --apply --backups; then
                printf '%s\n' 'Retention cleanup failed. Retrying in one hour.' >&2
            fi
            sleep 3600
        done
    ) &
    (
        while :; do
            if ! runuser -u www-data -- php /var/www/html/bin/send-mail.php; then
                printf '%s\n' 'Mail worker failed. Retrying in 15 seconds.' >&2
            fi
            sleep 15
        done
    ) &
fi

exec docker-php-entrypoint "$@"
