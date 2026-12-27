#!/usr/bin/env bash
set -euo pipefail

mkdir -p bootstrap/cache storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
chmod -R 777 bootstrap/cache storage

if [ ! -f .env ]; then
  cp .env.example .env
  sed -i "s/DB_PASSWORD=CHANGE_ME_IN_ENV/DB_PASSWORD=dev_only_change_me/" .env
  php artisan key:generate --force
fi

php artisan package:discover --ansi
php artisan migrate --force
php artisan db:seed --force
echo "Projeto Laravel 13 limpo inicializado com sucesso."
