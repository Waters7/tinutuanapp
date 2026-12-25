#!/bin/sh
set -e
php artisan config:cache --quiet
php artisan view:cache --quiet
exec "$@"
