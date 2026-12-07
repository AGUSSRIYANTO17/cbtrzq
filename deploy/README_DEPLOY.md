# Pemasangan RZQ EXAM dengan Nginx + Redis

Isi folder `deploy/`:
| Berkas | Fungsi |
|---|---|
| `install-ubuntu.sh` | Pemasang satu server (Ubuntu): Nginx, PHP-FPM, MariaDB, Redis |
| `nginx/cbt.conf` | Konfigurasi situs Nginx (satu server / server aplikasi) |
| `nginx/loadbalancer.conf` | Nginx sebagai penyeimbang beban 2+ server |
| `nginx/nginx-main-tuning.conf` | Penyetelan `nginx.conf` untuk ribuan koneksi |
| `php/cbt-fpm-pool.conf`, `php/cbt-php.ini` | Penyetelan PHP-FPM & OPcache |
| `redis.conf` | Cuplikan konfigurasi Redis |
| `docker/`, `../docker-compose.yml` | Alternatif Docker: Nginx + PHP + MariaDB + Redis (`docker/make-cluster.sh N` untuk N server) |
| `cluster/` | Banyak server: pemasang server data/aplikasi, `cbt-lb`, HAProxy, keepalived |

## A. Satu server (paling mudah)
```bash
sudo bash deploy/install-ubuntu.sh ujian.sekolah.sch.id
```
Ikuti petunjuk yang tercetak (install.php, tambah blok `redis` di config.php, certbot untuk HTTPS).

## B. Docker
```bash
docker compose up -d --build
```
Ubah sandi di `docker-compose.yml` lebih dulu, buka `/install.php`, host DB `db`, dan di config.php isi `redis.host = 'redis'`.

## C. Banyak server + load balancer
Panduan lengkap (pemasang otomatis, `cbt-lb` untuk tambah/hapus/drain server, HAProxy, keepalived, Docker, rolling update): **`cluster/README_CLUSTER.md`**.
Ringkas: `cluster/install-data-node.sh` (DB + Redis + NFS) → `cluster/install-app-node.sh` di tiap server aplikasi → `cluster/cbt-lb install` / `cluster/haproxy.cfg` di load balancer. Docker: `docker/make-cluster.sh N`.

## Mengaktifkan Redis di aplikasi
`config.php`:
```php
'redis' => ['enabled' => true, 'host' => '127.0.0.1', 'port' => 6379, 'password' => 'SANDI', 'prefix' => 'cbt:', 'session' => true],
```
Butuh ekstensi PHP `redis` (`apt install php-redis`). Yang berubah:
- sesi login disimpan di Redis (bukan berkas) — wajib untuk banyak server;
- pantauan Peserta Live di-cache 3 detik, jadi banyak pengawas tidak membebani database.
Bila Redis mati/tidak terhubung, aplikasi otomatis kembali memakai sesi berkas dan mencatat peringatan di log PHP. Status tampil di Dashboard Admin (kartu "Redis & Cache").
