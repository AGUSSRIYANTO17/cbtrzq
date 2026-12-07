#!/usr/bin/env bash
# RZQ EXAM — pemasang SERVER APLIKASI (Ubuntu 22.04/24.04) untuk mode banyak server: Nginx + PHP-FPM + mount NFS.
# Jalankan dari folder aplikasi (hasil ekstrak zip) sebagai root.
#   Server pertama : sudo bash deploy/cluster/install-app-node.sh --nfs 10.0.0.3:/srv/cbt-storage --lb 10.0.0.10
#                    lalu buka http://IP_SERVER:8080/install.php (lewat LB / --admin-ip), tambahkan blok cluster di config.php
#   Server lain    : sudo bash deploy/cluster/install-app-node.sh --nfs 10.0.0.3:/srv/cbt-storage --lb 10.0.0.10 --config /root/config.php
#                    (config.php disalin dari server pertama; isinya HARUS identik di semua server)
set -euo pipefail
NFS=""; LB=""; PORT=8080; CONFIG=""; ADMIN=""; NODE=""; APP_DIR=/var/www/cbt; MNT=/mnt/cbt-shared; CHILDREN=100
while [ $# -gt 0 ]; do case "$1" in
  --nfs) NFS="$2"; shift 2;; --lb) LB="$2"; shift 2;; --port) PORT="$2"; shift 2;; --config) CONFIG="$2"; shift 2;;
  --admin-ip) ADMIN="$2"; shift 2;; --node-id) NODE="$2"; shift 2;; --children) CHILDREN="$2"; shift 2;;
  *) echo "Opsi tidak dikenal: $1"; exit 1;; esac; done
[ "$(id -u)" -eq 0 ] || { echo "Jalankan sebagai root."; exit 1; }
[ -n "$NFS" ] && [ -n "$LB" ] || { echo "Wajib: --nfs HOST:/jalur --lb IP_LB[,IP_LB2]  (opsional: --config FILE --admin-ip IP --node-id NAMA --port 8080)"; exit 1; }
SRC="$(cd "$(dirname "$(readlink -f "$0")")/../.." && pwd)"
[ -f "$SRC/index.php" ] || { echo "index.php tidak ditemukan di $SRC"; exit 1; }

PHPV=$(apt-cache policy php-fpm | awk '/Candidate/{print $2}' | cut -d+ -f1 | cut -d. -f1,2); PHPV=${PHPV:-8.2}
apt-get update
DEBIAN_FRONTEND=noninteractive apt-get install -y nginx nfs-common chrony curl rsync "php${PHPV}-fpm" "php${PHPV}-mysql" "php${PHPV}-mbstring" "php${PHPV}-xml" "php${PHPV}-gd" "php${PHPV}-curl" "php${PHPV}-zip" "php${PHPV}-intl" "php${PHPV}-redis"
systemctl enable --now chrony

# --- Storage bersama (NFS) ---
mkdir -p "$MNT"
grep -q " $MNT " /etc/fstab || echo "$NFS $MNT nfs4 rw,hard,noatime,nconnect=4,_netdev 0 0" >> /etc/fstab
mountpoint -q "$MNT" || mount "$MNT"
touch "$MNT/.rw-test" && rm -f "$MNT/.rw-test" || { echo "NFS $MNT tidak bisa ditulis"; exit 1; }

# --- Berkas aplikasi ---
mkdir -p "$APP_DIR"
rsync -a --exclude 'deploy' --exclude '*.zip' --exclude 'storage/*' --exclude 'config.php' --exclude 'license-tool.php' "$SRC"/ "$APP_DIR"/
mkdir -p "$APP_DIR/storage"
if [ -n "$CONFIG" ]; then
  install -m 640 "$CONFIG" "$APP_DIR/config.php"; rm -f "$APP_DIR/install.php"
  grep -q "storage_path" "$APP_DIR/config.php" || echo "PERINGATAN: config.php belum berisi 'storage_path' => '$MNT' !"
else
  echo "Server pertama: install.php dibiarkan agar bisa dipakai; HAPUS setelah instalasi selesai."
fi
if [ -n "$NODE" ]; then echo "Catatan: node_id per server diatur lewat nama host (hostnamectl set-hostname $NODE) agar config.php tetap identik."; fi
chown -R www-data:www-data "$APP_DIR"

# --- PHP-FPM ---
cp "$SRC/deploy/php/cbt-php.ini" "/etc/php/${PHPV}/fpm/conf.d/90-cbt.ini"
POOL="/etc/php/${PHPV}/fpm/pool.d/www.conf"
sed -i -E "s/^;?pm\.max_children.*/pm.max_children = ${CHILDREN}/; s/^;?pm\.start_servers.*/pm.start_servers = 25/; s/^;?pm\.min_spare_servers.*/pm.min_spare_servers = 15/; s/^;?pm\.max_spare_servers.*/pm.max_spare_servers = 40/; s/^;?pm\.max_requests.*/pm.max_requests = 500/" "$POOL"
grep -q '^request_terminate_timeout' "$POOL" || echo 'request_terminate_timeout = 120s' >> "$POOL"

# --- Nginx (hanya LB yang boleh mengakses) ---
ALLOW="    allow 127.0.0.1;"
for ip in ${LB//,/ } ${ADMIN//,/ }; do ALLOW="$ALLOW"$'\n'"    allow $ip;"; done
ALLOW="$ALLOW"$'\n'"    deny all;"
sed -e "s/__PORT__/${PORT}/g" -e "s/__PHPV__/${PHPV}/g" "$SRC/deploy/nginx/cbt-node.conf" | awk -v a="$ALLOW" '{ if ($0=="__ALLOW__") print a; else print }' > /etc/nginx/sites-available/cbt-node
ln -sf /etc/nginx/sites-available/cbt-node /etc/nginx/sites-enabled/cbt-node
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl restart "php${PHPV}-fpm"; systemctl reload nginx

echo; echo "Uji kesehatan lokal:"
curl -s -m 5 -o /dev/null -w "  http://127.0.0.1:${PORT}/healthz.php -> HTTP %{http_code}\n" "http://127.0.0.1:${PORT}/healthz.php" || true
cat <<MSG

Selesai. Langkah berikutnya:
 1. (server pertama) buka install.php, lalu tambahkan ke config.php: storage_path=$MNT, blok redis, trusted_proxies, cluster (lihat /root/cbt-cluster-credentials.txt di server data). Hapus install.php.
 2. Pastikan config.php IDENTIK di semua server (secret_key sama!). Jangan ubah secret_key sesudahnya.
 3. Daftarkan server ini di load balancer:  cbt-lb add $(hostname -I | awk '{print $1}'):${PORT}
 4. Dashboard Admin -> kartu "Server Aplikasi" harus menampilkan semua server tanpa peringatan.
MSG
