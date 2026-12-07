#!/usr/bin/env bash
# RZQ EXAM — pemasang satu server (Ubuntu 22.04/24.04): Nginx + PHP-FPM + MariaDB + Redis.
# Jalankan sebagai root dari folder aplikasi:  sudo bash deploy/install-ubuntu.sh ujian.sekolah.sch.id
set -euo pipefail
DOMAIN="${1:-_}"
APP_DIR=/var/www/cbt
PHPV=$(apt-cache policy php-fpm | awk '/Candidate/{print $2}' | cut -d+ -f1 | cut -d. -f1,2)
PHPV=${PHPV:-8.2}
apt-get update
apt-get install -y nginx mariadb-server redis-server "php${PHPV}-fpm" "php${PHPV}-mysql" "php${PHPV}-mbstring" "php${PHPV}-xml" "php${PHPV}-gd" "php${PHPV}-curl" "php${PHPV}-zip" "php${PHPV}-intl" "php${PHPV}-redis" unzip
mkdir -p "$APP_DIR"
rsync -a --exclude deploy --exclude '*.zip' ./ "$APP_DIR"/ 2>/dev/null || cp -a ./. "$APP_DIR"/
chown -R www-data:www-data "$APP_DIR"
RPASS=$(head -c 24 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 24)
DBPASS=$(head -c 24 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 24)
mysql -e "CREATE DATABASE IF NOT EXISTS cbt_sekolah CHARACTER SET utf8mb4; CREATE USER IF NOT EXISTS 'cbt_user'@'localhost' IDENTIFIED BY '${DBPASS}'; GRANT ALL ON cbt_sekolah.* TO 'cbt_user'@'localhost';"
sed -i "s/^# *requirepass .*/requirepass ${RPASS}/; s/^requirepass .*/requirepass ${RPASS}/" /etc/redis/redis.conf
grep -q '^requirepass' /etc/redis/redis.conf || echo "requirepass ${RPASS}" >> /etc/redis/redis.conf
grep -q '^maxmemory ' /etc/redis/redis.conf || printf 'maxmemory 512mb\nmaxmemory-policy volatile-lru\n' >> /etc/redis/redis.conf
systemctl restart redis-server
cp deploy/php/cbt-php.ini "/etc/php/${PHPV}/fpm/conf.d/90-cbt.ini"
sed -e "s/server_name .*/server_name ${DOMAIN};/" -e "s#php8.2-fpm.sock#php${PHPV}-fpm.sock#" deploy/nginx/cbt.conf > /etc/nginx/sites-available/cbt
ln -sf /etc/nginx/sites-available/cbt /etc/nginx/sites-enabled/cbt
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx && systemctl restart "php${PHPV}-fpm"
cat <<MSG

Selesai. Langkah berikutnya:
1. Buka http://${DOMAIN}/install.php  -> host DB: 127.0.0.1, nama: cbt_sekolah, user: cbt_user, sandi: ${DBPASS}
2. Di ${APP_DIR}/config.php tambahkan:
   'redis' => ['enabled' => true, 'host' => '127.0.0.1', 'port' => 6379, 'password' => '${RPASS}', 'prefix' => 'cbt:', 'session' => true],
3. HTTPS: apt install certbot python3-certbot-nginx && certbot --nginx -d ${DOMAIN}
4. Cek Dashboard Admin -> kartu "Redis & Cache" harus berstatus Terhubung.
MSG
