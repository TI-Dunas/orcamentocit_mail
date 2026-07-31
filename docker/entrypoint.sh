#!/bin/sh
set -e

cd /var/www/html

# Garante que o arquivo do banco SQLite existe (importante quando um volume
# novo e vazio é montado em /var/www/html/database)
if [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite
fi

chmod -R 775 storage bootstrap/cache database

# Aplica migrations pendentes a cada subida do container
php artisan migrate --force

# Garante que o usuário admin padrão existe (idempotente)
php artisan db:seed --force

# Roda o agendador do Laravel em segundo plano (verifica e-mails a cada 5 min)
php artisan schedule:work >> storage/logs/schedule.log 2>&1 &

exec "$@"
