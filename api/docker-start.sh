#!/bin/sh
set -e
composer install --no-interaction
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console app:catalog:import
php bin/console app:demo:load
PHP_CLI_SERVER_WORKERS=4 exec php -S 0.0.0.0:8000 -t public
