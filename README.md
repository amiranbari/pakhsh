
docker compose exec pakhsh-app \
composer install --no-dev --prefer-dist --optimize-autoloader



docker compose exec pakhsh-app php artisan optimize:clear


docker compose exec pakhsh-app php artisan storage:link


docker compose exec pakhsh-app php artisan config:cache



