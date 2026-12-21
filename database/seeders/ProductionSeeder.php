<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call(CategorySeeder::class);
            foreach (['Jakarta', 'Bekasi', 'Tangerang', 'Cikarang', 'Bandung', 'Mojokerto', 'Solo'] as $wilayah) {
                Region::firstOrCreate(['name' => $wilayah]);
            }
        });
    }
}
