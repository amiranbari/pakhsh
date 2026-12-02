cd /opt/lovender-market


sudo mkdir -p /opt/backups/postgres
sudo chmod 700 /opt/backups/postgres



docker compose exec -T postgres \
pg_dump -U lovender_user -d lovender_market -Fc \
> /opt/backups/postgres/lovender_market-before-pakhsh.dump

sudo chmod 600 \
/opt/backups/postgres/lovender_market-before-pakhsh.dump


docker compose exec postgres \
createdb -U lovender_user -O lovender_user pakhsh


docker compose exec -T postgres \
pg_restore \
-U lovender_user \
--no-owner \
--no-acl \
--exit-on-error \
-d pakhsh \
< /opt/backups/postgres/lovender_market-before-pakhsh.dump


cp /opt/shikoopick/.env /opt/pakhsh/.env


docker compose up -d pakhsh-app



docker compose exec pakhsh-app \
composer install --no-dev --prefer-dist --optimize-autoloader


docker compose run --rm node npm install


docker compose run --rm node npm install --save-dev laravel-mix-merge-manifest@2


docker compose run --rm node npm run production


docker compose exec pakhsh-app php artisan optimize:clear


docker compose exec pakhsh-app php artisan storage:link


docker compose exec pakhsh-app php artisan config:cache

