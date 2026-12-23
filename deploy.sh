#!/bin/bash
set -e

php artisan config:clear
php artisan migrate --force --seed --no-interaction
exec php -S 0.0.0.0:8080 -t public
