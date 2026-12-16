# Panduan Docker - Data Teknis Service Delivery

Tiga container: **web** (Nginx), **app** (PHP 8.3-FPM), **db** (MySQL 8). Data tersimpan di dua volume (`db_data`, `app_storage`) sehingga aman saat container dibuat ulang. Kode belum pernah dibangun di mesin Anda, jadi bila ada error saat build, kirim pesannya ke saya.

## Yang sudah dibersihkan agar ringan dan cepat
- Tidak ada paket dev (`--no-dev`), tes, bawaan skeleton Laravel, atau alat build CSS di image.
- Tidak ada data contoh: seeder karyawan, asset, user contoh, dan lokasi contoh dibuang dari image. Yang dibuat hanya kategori, 7 wilayah, dokumen WI-SD-001, dan satu Super Admin.
- Cache konfigurasi, route, view, dan event dibuat otomatis; OPcache aktif tanpa cek ulang file; Nginx memberi cache 30 hari untuk CSS/JS/font/gambar dan kompresi gzip.
- Sesi dan cache memakai file (tanpa Redis), log ke stderr level warning, tanpa queue/worker.
- Port database tidak dibuka ke luar. Alpine.js diunduh sekali saat build (setelah itu aplikasi tidak butuh internet).

## Pasang
1. Pasang Docker Desktop (Windows) atau Docker Engine + Compose plugin (Linux).
2. Di folder proyek ini: salin `docker.env.example` menjadi `docker.env`, lalu isi:
   - `DB_PASSWORD` dan `MYSQL_PASSWORD` (harus sama), `MYSQL_ROOT_PASSWORD`
   - `INITIAL_ADMIN_EMAIL` dan `INITIAL_ADMIN_PASSWORD` (minimal 10 karakter)
   - `APP_URL` sesuai alamat yang dipakai
3. Jalankan:
```
docker compose up -d --build
docker compose logs -f app
```
Build pertama butuh internet dan beberapa menit. Setelah log menampilkan php-fpm siap, buka **http://localhost:8080** dan login dengan akun dari `docker.env`. Password wajib diganti pada login pertama.

## Perintah harian
```
docker compose ps                 # status
docker compose logs -f app        # log aplikasi
docker compose restart            # mulai ulang
docker compose down               # matikan (data tetap aman)
```
**Jangan** memakai `docker compose down -v`: itu menghapus database dan semua berkas unggahan.

## Update aplikasi
Salin file patch baru ke folder proyek, lalu:
```
docker compose up -d --build
```
Migration dijalankan otomatis saat container app mulai.

## Backup
```
docker compose exec db sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction dtsd' > backup-dtsd.sql
docker run --rm -v dtsd_app_storage:/data -v "%cd%":/backup alpine tar czf /backup/storage-backup.tgz -C /data .
```
(Di Linux ganti `%cd%` dengan `$(pwd)`.) Simpan hasilnya di disk atau server lain.

## Di server (VPS internal)
- Ubah `"8080:80"` di `docker-compose.yml` menjadi `"80:80"`, atau letakkan Nginx/Traefik HTTPS di depannya dan teruskan ke port ini.
- Isi `APP_URL` dengan alamat sebenarnya (misalnya `https://dtsd.perusahaan.local`).
- Batasi akses firewall hanya dari jaringan kantor.

## Masalah umum
- **Container app berhenti dengan pesan "Isi INITIAL_ADMIN_EMAIL..."**: lengkapi `docker.env`, lalu `docker compose up -d`.
- **Halaman 502**: container app belum siap; tunggu satu menit atau lihat `docker compose logs app`.
- **Lupa password Super Admin**: gunakan menu reset dari Super Admin lain, atau `docker compose exec app php artisan tinker`.
