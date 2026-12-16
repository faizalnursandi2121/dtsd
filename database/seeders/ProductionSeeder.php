<?php

namespace Database\Seeders;

use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Untuk server sungguhan: hanya kategori, sub kategori, dan satu Super Admin.
 * Tidak membuat data contoh dan tidak membuat akun Admin dengan password bawaan.
 * Email dan password diambil dari .env: INITIAL_ADMIN_EMAIL dan INITIAL_ADMIN_PASSWORD.
 * Wilayah (tanpa lokasi contoh) dan dokumen WI-SD-001 ikut dibuat; pelanggan diisi lewat menu Master Data.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('INITIAL_ADMIN_EMAIL');
        $password = env('INITIAL_ADMIN_PASSWORD');
        if (! $email || ! $password || strlen($password) < 10) {
            throw new \RuntimeException('Isi INITIAL_ADMIN_EMAIL dan INITIAL_ADMIN_PASSWORD (minimal 10 karakter) di file .env terlebih dahulu.');
        }

        $this->call(CategorySeeder::class);
        foreach (['Jakarta', 'Bekasi', 'Tangerang', 'Cikarang', 'Bandung', 'Mojokerto', 'Solo'] as $wilayah) {
            Region::firstOrCreate(['name' => $wilayah]);
        }

        User::updateOrCreate(['email' => $email], [
            'name' => 'Super Admin', 'password' => $password, 'role' => 'super_admin',
            'region_id' => null, 'is_active' => true, 'must_change_password' => true,
        ]);

        WiSd001Seeder::import(User::where('email', $email)->value('id'));
    }
}
