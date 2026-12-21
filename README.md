# Data Teknis Service Delivery

Aplikasi web untuk mengelola data teknis dan kegiatan operasional service delivery. Aplikasi menyediakan pengelolaan aset, pekerjaan lapangan, dokumen kerja, dan laporan dengan pembatasan akses berdasarkan peran serta cakupan pengguna.

## Fitur

- Data aset, foto, serta transaksi barang masuk dan keluar.
- Data karyawan, wilayah, kategori, pelanggan, dan jenis layanan.
- Jadwal dan laporan preventive maintenance (PM), termasuk kuota dan persetujuan.
- Survei, work instruction, checklist, dan lampiran.
- Dashboard, log aktivitas, serta ekspor PDF dan Excel.
- Akun Super Admin dan Admin dengan hak akses sesuai peran dan cakupan wilayah atau lokasi.

## Teknologi

Aplikasi menggunakan Laravel 12 dan PHP 8.4-FPM, MySQL 8, serta Nginx. Antarmuka menggunakan Blade, CSS, dan Alpine.js. Dependensi PHP dikunci di `composer.lock`; Alpine.js diunduh saat build image, sehingga build membutuhkan akses internet.

## Menjalankan dengan Docker

Persyaratan: Docker Engine atau Docker Desktop dengan Docker Compose plugin, serta akses internet saat build pertama.

1. Salin `.env.example` menjadi `.env`:

   ```sh
   cp .env.example .env
   ```

2. Isi nilai berikut di `.env`:

   - `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` harus sama dengan `MYSQL_DATABASE`, `MYSQL_USER`, dan `MYSQL_PASSWORD`.
   - `MYSQL_ROOT_PASSWORD` untuk akun root MySQL.
   - `APP_URL` sesuai alamat yang digunakan. Untuk akses lokal bawaan, gunakan `http://localhost:8080`.

3. Bangun dan jalankan container:

   ```sh
   docker compose -f docker-compose.yml -f docker/compose.local.yml up -d --build
   docker compose logs -f app
   ```

4. Setelah PHP-FPM siap, ambil kode setup sekali pakai dari container:

   ```sh
   docker compose exec app cat /var/www/html/storage/app/.setup_token
   ```

5. Buka [http://localhost:8080/setup](http://localhost:8080/setup), isi kode tersebut dan buat akun Super Admin pertama. Gunakan password minimal 12 karakter yang mengandung huruf dan angka. Setelah berhasil, masuk melalui `/masuk` dan formulir setup akan ditutup permanen.

File `docker/compose.local.yml` membuka port web hanya di loopback. Atur `WEB_PORT` di `.env` jika ingin memakai port lokal lain. Migrasi dan data dasar dibuat saat container aplikasi dimulai; akun pertama dan dokumen WI-SD-001 dibuat melalui setup browser.

Perintah operasional:

```sh
docker compose ps
docker compose logs -f app
docker compose down
```

`docker compose down` menghentikan container tanpa menghapus volume. Jangan gunakan `down -v` jika database dan unggahan masih diperlukan.

## Deployment di Dokploy

1. Buat aplikasi **Docker Compose**, hubungkan repository, dan pilih `docker-compose.yml`. Gunakan mode Compose karena image dibangun dari source.
2. Masukkan isi `.env.example` yang sudah disesuaikan ke tab **Environment**. Isi password database serta `APP_URL` dengan URL publik HTTPS.
3. Atur `TRUST_PROXIES=true` hanya jika seluruh trafik melewati Traefik atau reverse proxy yang dipercaya. Jangan mengaktifkannya jika Nginx dapat diakses langsung oleh jaringan yang tidak dipercaya.
4. Di tab **Domains**, arahkan domain ke service `web` pada port container `80`, lalu atur HTTPS. Arahkan DNS ke server dan lakukan deploy. Konfigurasi utama tidak membuka port host; `docker/compose.local.yml` hanya untuk akses lokal.
5. Periksa log `app` dan status layanan setelah deploy. Gunakan terminal container `app` di Dokploy untuk membaca `/var/www/html/storage/app/.setup_token`, lalu buka `https://domain-anda/setup` untuk membuat Super Admin pertama. Perlakukan kode sebagai rahasia dan selesaikan setup segera. Perubahan domain Compose memerlukan redeploy.

Lihat dokumentasi resmi [Docker Compose di Dokploy](https://docs.dokploy.com/docs/core/docker-compose) dan [pengaturan domain Compose](https://docs.dokploy.com/docs/core/docker-compose/domains).

## Tampilan tidak memuat CSS di Dokploy

Jika situs dibuka melalui HTTPS tetapi tampil tanpa gaya, periksa tab Network atau Console pada browser. Pastikan `APP_URL` menggunakan alamat HTTPS yang benar dan atur `TRUST_PROXIES=true` di Environment Dokploy jika semua trafik melewati Traefik yang dipercaya. Tanpa pengaturan proxy tersebut, Laravel dapat menghasilkan URL aset HTTP yang diblokir browser sebagai mixed content. Simpan perubahan, deploy ulang, lalu muat ulang halaman tanpa cache. Jangan mengaktifkan kepercayaan proxy jika Nginx dapat diakses langsung oleh jaringan yang tidak dipercaya.

## Data dan pemeliharaan

- Volume `db_data` menyimpan database; `app_storage` menyimpan unggahan dan data aplikasi. Nama volume aktual bergantung pada nama project Compose.
- Jika `APP_KEY` kosong, aplikasi membuat kunci sekali dan menyimpannya di `app_storage`. Pertahankan kunci tersebut dan backup bersama database serta unggahan; perubahan atau kehilangan kunci dapat membuat data terenkripsi dan sesi lama tidak dapat dibaca.
- Backup database secara konsisten, misalnya menggunakan `mysqldump --single-transaction`, dan backup volume `app_storage`. Simpan salinan di luar server dan uji pemulihannya, terutama sebelum migrasi atau pembaruan.
- Setup hanya tersedia sebelum akun pertama dibuat; status penyelesaiannya disimpan di database. Pada database yang sudah memiliki pengguna, setup tetap tertutup.
- Gunakan satu replika aplikasi: sesi dan cache masih berbasis file, sedangkan migrasi dan inisialisasi berjalan saat startup.
- MySQL hanya menggunakan variabel inisialisasi ketika volume database masih kosong. Mengubah password di `.env` tidak otomatis mengubah akun database yang sudah ada.
- Saat berpindah dari konfigurasi lama yang memakai `docker.env`, pindahkan nilainya ke `.env`. Pastikan nama project dan volume yang digunakan sama sebelum deployment agar data lama tetap terhubung.
- Perbarui image dasar dan dependensi secara berkala. Uji perubahan dan lakukan backup sebelum memperbarui aplikasi.

## Struktur proyek

```text
app/                 Controller, model, layanan, dan ekspor
bootstrap/           Bootstrap aplikasi Laravel
config/              Konfigurasi aplikasi
database/            Migrasi, seeder, dan data awal
docker/              Konfigurasi PHP, Nginx, dan Compose lokal
public/              Aset dan titik masuk web
resources/views/     Tampilan Blade
routes/              Rute aplikasi
Dockerfile           Build image PHP-FPM dan Nginx
docker-compose.yml   Layanan aplikasi, web, dan database
.env.example         Contoh variabel lingkungan
```

## Pemeriksaan

Setelah dependensi Composer tersedia, uji inisialisasi akun awal dengan:

```sh
php tests/initial-setup.php
```

Pengujian ini membutuhkan ekstensi PHP SQLite. Untuk memvalidasi konfigurasi Compose tanpa menjalankan container:

```sh
docker compose --env-file .env.example config --no-env-resolution --quiet
docker compose --env-file .env.example -f docker-compose.yml -f docker/compose.local.yml config --no-env-resolution --quiet
```
