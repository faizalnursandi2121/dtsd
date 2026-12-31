# Update: PM Harian, PM Bulanan, dan Dokumentasi

## Langkah pasang
**Laragon:** salin isi patch ke `C:\laragon\www\dtsd` (timpa), lalu
`php artisan migrate` (jangan `migrate:fresh`), `php artisan route:clear`, `php artisan view:clear`, Ctrl+F5.
Naikkan `max_input_vars = 5000` di php.ini Laragon (form bulanan besar), lalu restart Apache.

**Docker:** salin ke `C:\dtsd-docker\dtsd-main`, jalankan `docker compose up -d --build` (migrasi otomatis).

**GitHub:** unggah file yang berubah (daftar di zip). Jangan unggah `docker.env` / `.zip`.

## Perubahan perilaku
- Admin: Jadwal PM hanya informasi. Tidak ada jadwalkan ulang / unggah / selesaikan. Jadwal Selesai hilang dari daftar.
- Super Admin: Jadwal PM = perencanaan + ringkasan sudah/belum per lokasi berkuota.
- Menu baru: PM Harian (Form + Dokumentasi Harian + Rekap 1-31) dan PM Bulanan (Form + Dokumentasi Bulanan).
- Admin mengisi, Simpan (Draft), lalu Simpan & Finalisasi (terkunci). Final PM Bulanan otomatis menandai jadwal Terlaksana.
- Super Admin hanya melihat/cetak/PDF, bisa Buka kembali atau Hapus.
- Cetak dan PDF mengikuti format form; hasil tidak 100% identik dengan PDF asli.

## Menu Template (Super Admin)
Menu: Data Preventive Maintenance > Template. Jalankan `php artisan migrate` (tabel `pm_templates`, `pm_template_locations`, kolom template di `pm_reports`), lalu `route:clear` dan `view:clear`.
- Buat / ubah / duplikat / hapus template untuk PM Harian atau PM Bulanan.
- Pilih bagian form dan dokumentasi yang tampil (bagian identitas dan pengesahan selalu tampil), tambah item pemeriksaan sendiri, dan batasi template untuk pelanggan tertentu (kosong = semua pelanggan).
- Tombol status "Tampil / Disembunyikan" menentukan template mana yang bisa dipilih Admin. Admin memilih template saat membuat PM Harian / PM Bulanan baru.
- Laporan yang sudah dibuat menyimpan salinan struktur template, jadi tidak berubah bila template diedit atau dihapus.
- Dua template bawaan "Standar ... (lengkap)" dibuat otomatis oleh migrasi.
