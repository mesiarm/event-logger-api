#!/bin/sh
set -e

# Konfigurácia sa ukladá do cache až pri štarte, keď sú známe premenné prostredia.
php artisan package:discover --quiet
php artisan optimize --quiet

exec "$@"
