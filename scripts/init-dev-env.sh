#!/usr/bin/env bash
set -euo pipefail

if [ ! -f .env ]; then
  cp .env.example .env
  DB_PASS=$(php -r "echo bin2hex(random_bytes(16));")
  sed -i "s/DB_PASSWORD=CHANGE_ME_IN_ENV/DB_PASSWORD=${DB_PASS}/" .env
  php artisan key:generate --force
fi

php artisan migrate --force
php artisan db:seed --force
echo "Projeto Laravel 13 limpo inicializado com sucesso."
