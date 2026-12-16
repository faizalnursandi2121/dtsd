<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

class RegionSeeder extends Seeder
{
    public function run(): void
    {
        // Lokasi hanyalah contoh; ubah lewat menu Master Data
        $data = [
            'Jakarta' => ['Kantor Pusat Jakarta', 'POP Jakarta Pusat', 'Gudang Jakarta'],
            'Bekasi' => ['Kantor Bekasi', 'POP Bekasi Barat'],
            'Tangerang' => ['Kantor Tangerang', 'POP Tangerang Selatan'],
            'Cikarang' => ['Kantor Cikarang', 'POP Cikarang Pusat'],
            'Bandung' => ['Kantor Bandung', 'POP Bandung Kota'],
            'Mojokerto' => ['Kantor Mojokerto', 'POP Mojokerto Kota'],
            'Solo' => ['Kantor Solo', 'POP Solo Kota'],
        ];
        foreach ($data as $wilayah => $lokasi) {
            $region = Region::firstOrCreate(['name' => $wilayah]);
            foreach ($lokasi as $nama) {
                $region->locations()->firstOrCreate(['name' => $nama]);
            }
        }
    }
}
