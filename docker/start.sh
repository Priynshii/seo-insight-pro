#!/bin/sh
# Render ka PORT use karo, database migrate karo, worker + scheduler chalao, phir Apache
set -e
cd /var/www/html

PORT="${PORT:-10000}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan package:discover --ansi
php artisan migrate --force
chown -R www-data:www-data storage bootstrap/cache

# Background queue worker (Search Console sync ke liye)
( while true; do runuser -u www-data -- php artisan queue:work --sleep=3 --tries=1 --max-time=3000 || true; sleep 2; done ) &

# Scheduler (roz subah ka sync). Free plan par service so jaaye to yeh bhi ruk jata hai.
( while true; do runuser -u www-data -- php artisan schedule:run >/dev/null 2>&1 || true; sleep 60; done ) &

exec apache2-foreground
