<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['Network Devices', ['uses_serial' => true, 'uses_condition' => true, 'uses_status' => true],
                ['Router', 'Switch', 'Access Point', 'Radio', 'CCTV', 'NVR', 'Media Converter', 'SFP', 'Orbit', 'Modem/ONT']],
            ['Peripherals', [],
                ['LAN USB Adaptor', 'Cable Console', 'Wifi Dongle']],
            ['Consumables', ['uses_unit' => true, 'uses_min_stock' => true],
                ['Kabel UTP Cat5', 'Kabel UTP Cat6', 'Konektor RJ45 Cat5/5E', 'Konektor RJ45 Cat6', 'Kabel FO', 'Patch Cord', 'Cable Ties', 'Isolasi']],
            ['Toolkit', ['uses_serial' => true, 'uses_condition' => true, 'uses_photo' => true],
                ['Crimping Tool', 'LAN Tester', 'Obeng Set', 'Tang', 'Mesin Bor', 'OTDR', 'Splicer', 'Tangga']],
            ['Alat Pelindung Diri (APD)', ['uses_size' => true, 'uses_condition' => true, 'uses_photo' => true],
                ['Helm Safety', 'Sepatu Safety', 'Sarung Tangan', 'Rompi', 'Full Body Harness', 'Kacamata Safety']],
        ];
        foreach ($data as $i => [$nama, $flags, $subs]) {
            $cat = Category::updateOrCreate(['name' => $nama], $flags + ['sort_order' => $i + 1]);
            foreach ($subs as $sub) {
                $cat->subCategories()->firstOrCreate(['name' => $sub]);
            }
        }
    }
}
