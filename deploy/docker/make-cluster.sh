#!/usr/bin/env bash
# RZQ EXAM — membuat docker-compose.cluster.yml + nginx-lb.conf untuk N server aplikasi (container PHP-FPM) di belakang satu Nginx load balancer.
#   bash deploy/docker/make-cluster.sh 4        # 4 container aplikasi
#   docker compose -f docker-compose.cluster.yml up -d --build
# Menambah/mengurangi: jalankan lagi dengan angka lain lalu "up -d" (peserta tidak terputus: sesi di Redis).
set -euo pipefail
N="${1:-3}"
[[ "$N" =~ ^[0-9]+$ ]] && [ "$N" -ge 1 ] || { echo "pakai: make-cluster.sh JUMLAH_SERVER (>=1)"; exit 1; }
cd "$(dirname "$0")/../.."

{
  echo "# DIBUAT OTOMATIS oleh deploy/docker/make-cluster.sh ($N server aplikasi)"
  echo "upstream cbt_php {"
  echo "    least_conn;"
  for i in $(seq "$N"); do echo "    server app$i:9000 max_fails=3 fail_timeout=10s;"; done
  echo "    keepalive 32;"
  echo "}"
  cat <<'CONF'
server {
    listen 80;
    server_name _;
    root /var/www/cbt;
    index index.php;
    client_max_body_size 64m;
    location ~ ^/(config(\.sample)?\.php|core/|app/|database/|storage/|deploy/|license-tool\.php|README.*\.md) { return 404; }
    location ~ /\. { return 404; }
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass cbt_php;
        fastcgi_keep_conn on;
        fastcgi_next_upstream error timeout;
        fastcgi_connect_timeout 3s;
        fastcgi_read_timeout 120;
    }
    location ~* \.(?:css|js|png|jpe?g|gif|svg|ico|woff2?|ttf)$ { expires 7d; access_log off; try_files $uri =404; }
}
CONF
} > deploy/docker/nginx-lb.conf

DEPS=""
for i in $(seq "$N"); do DEPS="${DEPS}${DEPS:+, }app$i"; done

{
  echo "# DIBUAT OTOMATIS oleh deploy/docker/make-cluster.sh: $N server aplikasi + 1 Nginx LB + MariaDB + Redis."
  echo "# Di config.php: 'redis' => ['enabled'=>true,'host'=>'redis','password'=>'SANDI_REDIS','session'=>true], 'storage_path' => '/var/www/cbt/storage',"
  echo "#                'trusted_proxies' => ['172.16.0.0/12'] (jaringan Docker), host DB 'db'."
  echo "services:"
  echo "  lb:"
  echo "    image: nginx:1.27-alpine"
  echo "    ports: [\"80:80\"]"
  echo "    volumes:"
  echo "      - ./deploy/docker/nginx-lb.conf:/etc/nginx/conf.d/default.conf:ro"
  echo "      - ./:/var/www/cbt:ro"
  echo "      - cbt_storage:/var/www/cbt/storage"
  echo "    depends_on: [$DEPS]"
  echo "    restart: unless-stopped"
  for i in $(seq "$N"); do
    echo "  app$i:"
    echo "    build: { context: ., dockerfile: deploy/docker/Dockerfile }"
    echo "    hostname: app$i"
    echo "    volumes:"
    echo "      - ./:/var/www/cbt"
    echo "      - cbt_storage:/var/www/cbt/storage"
    echo "    depends_on: [db, redis]"
    echo "    restart: unless-stopped"
  done
  cat <<'YML'
  db:
    image: mariadb:11
    environment:
      MARIADB_DATABASE: cbt_sekolah
      MARIADB_USER: cbt_user
      MARIADB_PASSWORD: GANTI_SANDI_DB
      MARIADB_ROOT_PASSWORD: GANTI_SANDI_ROOT
    command: ["--innodb-buffer-pool-size=2G", "--max-connections=800", "--character-set-server=utf8mb4"]
    volumes: [cbt_db:/var/lib/mysql]
    restart: unless-stopped
  redis:
    image: redis:7-alpine
    command: ["redis-server", "--requirepass", "SANDI_REDIS", "--maxmemory", "512mb", "--maxmemory-policy", "volatile-lru", "--save", ""]
    restart: unless-stopped
volumes:
  cbt_db:
  cbt_storage:
  # Banyak HOST Docker -> storage lewat NFS (ganti definisi cbt_storage di atas):
  # cbt_storage:
  #   driver: local
  #   driver_opts: { type: nfs, o: "addr=10.0.0.3,rw,nfsvers=4", device: ":/srv/cbt-storage" }
YML
} > docker-compose.cluster.yml
echo "Dibuat: docker-compose.cluster.yml dan deploy/docker/nginx-lb.conf ($N server aplikasi)."
echo "Jalankan: docker compose -f docker-compose.cluster.yml up -d --build"
