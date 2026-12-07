#!/usr/bin/env bash
# RZQ EXAM — pemasang SERVER DATA (Ubuntu 22.04/24.04): MariaDB + Redis + NFS storage (+ chrony untuk sinkron jam).
# Contoh:  sudo bash install-data-node.sh --bind 10.0.0.3 --subnet 10.0.0.0/24 --nodes 3
set -euo pipefail
BIND=""; SUBNET=""; NODES=2; CHILDREN=100; DBNAME=cbt_sekolah; DBUSER=cbt_user; ALLOWHOST=""; STORAGE=/srv/cbt-storage
while [ $# -gt 0 ]; do case "$1" in
  --bind) BIND="$2"; shift 2;; --subnet) SUBNET="$2"; shift 2;; --nodes) NODES="$2"; shift 2;;
  --children) CHILDREN="$2"; shift 2;; --db-name) DBNAME="$2"; shift 2;; --db-user) DBUSER="$2"; shift 2;;
  --allow-host) ALLOWHOST="$2"; shift 2;; --storage) STORAGE="$2"; shift 2;;
  *) echo "Opsi tidak dikenal: $1"; exit 1;; esac; done
[ "$(id -u)" -eq 0 ] || { echo "Jalankan sebagai root."; exit 1; }
[ -n "$BIND" ] && [ -n "$SUBNET" ] || { echo "Wajib: --bind IP_PRIVAT_SERVER_INI --subnet 10.0.0.0/24 [--nodes JUMLAH_SERVER_APLIKASI]"; exit 1; }
if [ -z "$ALLOWHOST" ]; then
  net="${SUBNET%/*}"; pfx="${SUBNET#*/}"; IFS=. read -r a b c d <<<"$net"
  case "$pfx" in 24) ALLOWHOST="$a.$b.$c.%";; 16) ALLOWHOST="$a.$b.%.%";; 8) ALLOWHOST="$a.%.%.%";; *) echo "Subnet /$pfx: isi --allow-host (mis. '10.0.%')"; exit 1;; esac
fi
rnd() { head -c 32 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 24; }
DBPASS=$(rnd); RPASS=$(rnd)
MAXCONN=$(( NODES * CHILDREN + 50 ))

apt-get update
DEBIAN_FRONTEND=noninteractive apt-get install -y mariadb-server redis-server nfs-kernel-server chrony

# --- MariaDB ---
cat > /etc/mysql/mariadb.conf.d/60-cbt-cluster.cnf <<CNF
[mysqld]
bind-address = ${BIND}
max_connections = ${MAXCONN}
character-set-server = utf8mb4
collation-server = utf8mb4_unicode_ci
innodb_buffer_pool_size = 2G
innodb_flush_log_at_trx_commit = 2
skip-name-resolve
CNF
systemctl restart mariadb
mysql -e "CREATE DATABASE IF NOT EXISTS \`${DBNAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DBUSER}'@'${ALLOWHOST}' IDENTIFIED BY '${DBPASS}';
ALTER USER '${DBUSER}'@'${ALLOWHOST}' IDENTIFIED BY '${DBPASS}';
GRANT ALL ON \`${DBNAME}\`.* TO '${DBUSER}'@'${ALLOWHOST}'; FLUSH PRIVILEGES;"

# --- Redis (sesi login + cache bersama) ---
cat > /etc/redis/cbt-cluster.conf <<CNF
bind 127.0.0.1 ${BIND}
protected-mode yes
requirepass ${RPASS}
maxmemory 512mb
maxmemory-policy volatile-lru
appendonly no
save ""
CNF
grep -q 'cbt-cluster.conf' /etc/redis/redis.conf || echo 'include /etc/redis/cbt-cluster.conf' >> /etc/redis/redis.conf
systemctl restart redis-server

# --- NFS: storage bersama (foto, rekaman kamera, gambar soal) ---
mkdir -p "$STORAGE"; chown 33:33 "$STORAGE"; chmod 775 "$STORAGE"      # 33 = www-data di Ubuntu
sed -i "\#^${STORAGE} #d" /etc/exports
echo "${STORAGE} ${SUBNET}(rw,sync,no_subtree_check,all_squash,anonuid=33,anongid=33)" >> /etc/exports
exportfs -ra
systemctl enable --now nfs-kernel-server chrony

CREDS=/root/cbt-cluster-credentials.txt
SECRET=$(head -c 32 /dev/urandom | od -An -tx1 | tr -d ' \n')
umask 077
cat > "$CREDS" <<TXT
Server data: ${BIND}
DB    : host=${BIND} nama=${DBNAME} user=${DBUSER} sandi=${DBPASS}
Redis : host=${BIND} sandi=${RPASS}
NFS   : ${BIND}:${STORAGE}
Saran secret_key (sama di semua server): ${SECRET}

Tambahkan ke config.php (di SEMUA server aplikasi, isinya identik):
    'storage_path' => '/mnt/cbt-shared',
    'redis'   => ['enabled' => true, 'host' => '${BIND}', 'port' => 6379, 'password' => '${RPASS}', 'prefix' => 'cbt:', 'session' => true],
    'trusted_proxies' => ['IP_LOAD_BALANCER'],
    'cluster' => ['expose_node_header' => true],
TXT
cat "$CREDS"
echo
echo "Disimpan di $CREDS (hanya root). Firewall: izinkan 3306, 6379, 2049 HANYA dari ${SUBNET}."
echo "Pastikan max_connections MariaDB (${MAXCONN}) >= jumlah server aplikasi x pm.max_children (${NODES} x ${CHILDREN})."
