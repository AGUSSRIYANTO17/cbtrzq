# RZQ EXAM — Banyak Server + Load Balancer

Beban ujian dibagi ke **2 sampai banyak server aplikasi** (S1, S2, S3, …). Menambah server = menambah kapasitas peserta bersamaan, tanpa mengubah kode.

```
Peserta ──► Load Balancer (Nginx / HAProxy)  [opsional: 2 LB + IP virtual keepalived]
                 ├──► S1  Nginx+PHP-FPM  ┐
                 ├──► S2  Nginx+PHP-FPM  ├──► Server Data:  MariaDB (database)
                 └──► S3 … Sn            ┘                  Redis   (sesi login + cache)
                                                            NFS     (foto, rekaman, gambar soal)
```

## Syarat agar banyak server bekerja
| Kebutuhan | Alasan | Cara |
|---|---|---|
| Sesi login di **Redis** | peserta tidak logout saat permintaan berikutnya ke server lain | `'redis' => ['enabled'=>true, 'session'=>true, ...]` |
| **Database** satu untuk semua | satu sumber data nilai/jawaban | `db.host` = server data |
| **Storage bersama (NFS)** | foto/rekaman/gambar soal yang diunggah lewat S1 harus terlihat di S2 | `'storage_path' => '/mnt/cbt-shared'` |
| **config.php identik** | `secret_key` sama (kartu ujian & lisensi), DB/Redis sama | salin dari server pertama |
| **Jam sinkron** (chrony/NTP) | timer & batas waktu ujian memakai jam server | dipasang otomatis oleh skrip |
| Tanpa `ip_hash` | satu sekolah = satu IP (NAT) → semua ke satu server | LB memakai `least_conn` |

Aplikasi sendiri **tanpa status lokal**, sehingga peserta boleh berpindah server di tengah ujian tanpa kehilangan jawaban.

## Yang ditambahkan di aplikasi (v8za)
- **Dashboard Admin → kartu "Server Aplikasi"**: semua server, status (Online/Drain/Mati), beban, RAM, permintaan/menit, versi PHP & kode. Muncul **peringatan** bila: storage tidak dipakai bersama, kode/config.php berbeda, sesi tidak di Redis, jam selisih > 2 detik.
- **`/healthz.php`**: pemeriksaan kesehatan untuk LB (200 sehat / 503: database, Redis, storage bermasalah atau server di-drain). Tidak membuat sesi.
- **Header `X-Served-By`**: nama server yang melayani (untuk uji pembagian beban).
- **`trusted_proxies`** di config.php: `X-Forwarded-For` hanya dipercaya dari LB, sehingga peserta tidak bisa memalsukan IP.
- **Kunci migrasi database** (`GET_LOCK`): update skema aman walau banyak server menerima peserta pertama bersamaan.
- Grafik tren dashboard merata-ratakan semua server; timeout koneksi DB 5 detik (DB mati tidak menahan worker 60 detik).

## Langkah pemasangan (Ubuntu, VM terpisah)
Contoh: LB `10.0.0.10`, data `10.0.0.3`, aplikasi `10.0.0.1`, `10.0.0.2`.

**1. Server data** (jalankan sekali):
```bash
sudo bash deploy/cluster/install-data-node.sh --bind 10.0.0.3 --subnet 10.0.0.0/24 --nodes 3
```
Mencetak sandi DB/Redis, jalur NFS, dan cuplikan config.php (juga di `/root/cbt-cluster-credentials.txt`).

**2. Server aplikasi pertama**
```bash
sudo bash deploy/cluster/install-app-node.sh --nfs 10.0.0.3:/srv/cbt-storage --lb 10.0.0.10
```
Buka `http://10.0.0.1:8080/install.php` (tambahkan `--admin-ip IP_KOMPUTER_ANDA` atau lewat LB), isi DB (host `10.0.0.3`). Lalu edit `/var/www/cbt/config.php` dan tambahkan:
```php
'storage_path' => '/mnt/cbt-shared',
'redis' => ['enabled' => true, 'host' => '10.0.0.3', 'port' => 6379, 'password' => 'SANDI_REDIS', 'prefix' => 'cbt:', 'session' => true],
'trusted_proxies' => ['10.0.0.10'],          // IP load balancer
'cluster' => ['expose_node_header' => true],
```
Hapus `install.php`.

**3. Server aplikasi berikutnya** (S2, S3, …; tiap server nama host berbeda):
```bash
scp s1:/var/www/cbt/config.php /root/config.php
sudo bash deploy/cluster/install-app-node.sh --nfs 10.0.0.3:/srv/cbt-storage --lb 10.0.0.10 --config /root/config.php
```

**4. Load balancer — pilih salah satu**

*Nginx (gratis, sederhana)*
```bash
sudo bash deploy/cluster/cbt-lb install          # pasang
sudo nano /etc/nginx/sites-available/cbt-lb      # server_name
sudo cbt-lb add 10.0.0.1 && sudo cbt-lb add 10.0.0.2
sudo certbot --nginx -d ujian.sekolah.sch.id     # HTTPS (wajib untuk kamera/GPS)
```
*HAProxy (pemeriksaan kesehatan AKTIF + halaman statistik)*: salin `deploy/cluster/haproxy.cfg` ke `/etc/haproxy/haproxy.cfg`, ganti IP/sandi, `systemctl reload haproxy`. Butuh HAProxy 2.2+.

Nginx gratis hanya mendeteksi server mati secara **pasif** (saat permintaan gagal, maks. 3 kali, lalu server dilewati 10 detik). HAProxy memeriksa `/healthz.php` tiap 3 detik dan menaikkan beban server baru bertahap (`slowstart`).

## Mengelola server (Nginx)
```bash
cbt-lb list                       # daftar server
cbt-lb add 10.0.0.3 [bobot]       # tambah server (bobot 2 = menerima 2x lebih banyak)
cbt-lb drain 10.0.0.2             # berhenti kirim permintaan baru (perawatan)
cbt-lb up 10.0.0.2                # aktifkan lagi
cbt-lb weight 10.0.0.2 3          # ubah bobot
cbt-lb remove 10.0.0.2            # hapus
cbt-lb check                      # cek /healthz.php tiap server
cbt-lb spread 100                 # kirim 100 permintaan lewat LB, tampilkan pembagian per server
```
Setiap perubahan menjalankan `nginx -t` dan `reload` (tanpa memutus koneksi); bila konfigurasi tidak valid, otomatis dikembalikan.

## Update aplikasi tanpa menghentikan ujian (rolling)
Per server, satu demi satu: `cbt-lb drain S1` → salin berkas baru ke S1 → uji `curl http://S1:8080/healthz.php` → `cbt-lb up S1` → ulangi untuk S2, dst. Selama update, kartu Dashboard menandai server yang **kodenya berbeda** sampai semuanya selesai. (Dengan HAProxy: `touch /var/www/cbt/.drain` di server, 503 pada healthz → LB berhenti mengirim; hapus berkas untuk mengaktifkan.)

## Docker (banyak container aplikasi)
```bash
bash deploy/docker/make-cluster.sh 4                       # 4 container aplikasi + Nginx LB + MariaDB + Redis
docker compose -f docker-compose.cluster.yml up -d --build
```
Untuk beberapa **host** Docker, ganti volume `cbt_storage` dengan volume NFS (contoh ada di berkas yang dihasilkan).

## Ukuran kapasitas
- Tiap peserta ± 0,3 permintaan/detik. Kapasitas total ≈ jumlah server × kapasitas satu server (lihat kartu "Kapasitas" di Dashboard tiap server).
- `max_connections` MariaDB ≥ **jumlah server × `pm.max_children`** (+50). Pemasang data menghitungnya dari `--nodes`.
- Bila database menjadi leher botol (CPU DB 100%), naikkan RAM/`innodb_buffer_pool_size` server data lebih dulu — menambah server aplikasi tidak membantu.
- Lakukan **uji beban** sebelum ujian besar. Cek pembagian: `cbt-lb spread 200`; angka tiap server seharusnya mirip (sesuai bobot).

## Titik tunggal kegagalan (SPOF)
| Komponen | Bila mati | Mitigasi |
|---|---|---|
| Server aplikasi | LB melewati server itu, peserta lanjut di server lain | ≥ 2 server |
| Load balancer | situs tidak terjangkau | 2 LB + IP virtual: `deploy/cluster/keepalived.conf.sample` |
| Redis | sesi hilang → peserta login ulang (jawaban tersimpan di DB aman) | sesi hanya cache; restart cepat. Untuk HA gunakan Redis Sentinel/Replica (di luar paket ini) |
| Database | ujian berhenti | cadangan rutin; replikasi MariaDB/Galera bila anggaran ada |
| NFS | unggah/rekaman gagal | cadangan rutin folder storage; server NFS di disk RAID |

## Pemecahan masalah
| Gejala | Penyebab & solusi |
|---|---|
| Peserta sering diminta login ulang | Sesi tidak di Redis. Dashboard → kartu "Redis & Cache" harus *Terhubung* dan "Penyimpanan sesi: redis" di SEMUA server |
| Foto/rekaman/gambar soal "hilang" sebagian | Storage tidak bersama. Dashboard menampilkan peringatan; cek `mount | grep cbt-shared` dan `storage_path` di tiap server |
| Semua peserta tercatat satu IP | `trusted_proxies` salah/kosong, atau LB tidak mengirim `X-Forwarded-For` |
| Hanya satu server yang sibuk | Cek `cbt-lb spread`, pastikan tidak memakai `ip_hash`; server lain mungkin `down`/gagal healthz |
| Kamera/GPS tidak jalan | Butuh HTTPS di LB (`certbot --nginx`) |
| `Too many connections` | Naikkan `max_connections` DB atau turunkan `pm.max_children` |
| healthz 503 | `curl "http://IP_SERVER:8080/healthz.php?detail=1"` dari server itu sendiri menampilkan komponen yang gagal (database/redis/storage/drain) |

## Keamanan
Batasi dengan firewall: server aplikasi (8080) hanya dari LB; MariaDB (3306), Redis (6379), NFS (2049) hanya dari subnet server. Jangan membuka Redis/DB ke internet.
