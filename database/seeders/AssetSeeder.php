<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Location;
use App\Models\Region;
use App\Models\SubCategory;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Seeder;

/** Data contoh asset (21 baris di semua kategori) beserta transaksi stok awal dan beberapa mutasi. */
class AssetSeeder extends Seeder
{
    public function run(): void
    {
        $super = User::where('role', 'super_admin')->firstOrFail();
        $day = now()->subDays(30)->toDateString();

        // wilayah, lokasi, sub kategori, merek, type, serial, jumlah, satuan, stok min, kondisi, ukuran
        $rows = [
            ['Jakarta', 'Kantor Pusat Jakarta', 'Router', 'MikroTik', 'RB750Gr3', 'JKT-RT-001', 1, 'Unit', null, 'Baik', null],
            ['Jakarta', 'POP Jakarta Pusat', 'Router', 'MikroTik', 'RB750Gr3', 'JKT-RT-002', 1, 'Unit', null, 'Rusak', null],
            ['Jakarta', 'Gudang Jakarta', 'Switch', 'TP-Link', 'TL-SG1024', null, 4, 'Unit', null, 'Baru', null],
            ['Jakarta', 'Kantor Pusat Jakarta', 'Access Point', 'Ubiquiti', 'UniFi U6-Lite', 'JKT-AP-001', 1, 'Unit', null, 'Baik', null],
            ['Jakarta', 'Gudang Jakarta', 'Kabel UTP Cat6', 'Belden', 'Cat6 305m', null, 250, 'Meter', 300, null, null],
            ['Jakarta', 'Gudang Jakarta', 'Konektor RJ45 Cat6', 'AMP', 'RJ45 Cat6', null, 120, 'Pcs', 100, null, null],
            ['Jakarta', 'Gudang Jakarta', 'Crimping Tool', 'Tekiro', 'CT-001', 'JKT-CT-001', 1, 'Unit', null, 'Baik', null],
            ['Bekasi', 'Kantor Bekasi', 'Router', 'MikroTik', 'RB750Gr3', 'BKS-RT-001', 1, 'Unit', null, 'Baik', null],
            ['Bekasi', 'Kantor Bekasi', 'LAN Tester', 'Krisbow', 'KW-LT', null, 2, 'Unit', null, 'Baru', null],
            ['Bekasi', 'POP Bekasi Barat', 'Helm Safety', 'Krisbow', 'Standar', null, 5, 'Unit', null, 'Baik', 'All Size'],
            ['Bekasi', 'Kantor Bekasi', 'Rompi', 'Krisbow', 'Reflektif', null, 4, 'Unit', null, 'Rusak', 'XL'],
            ['Bekasi', 'Kantor Bekasi', 'Patch Cord', 'Belden', 'Cat6 1m', null, 40, 'Pcs', 50, null, null],
            ['Tangerang', 'Kantor Tangerang', 'CCTV', 'Hikvision', 'DS-2CD1023', 'TGR-CC-001', 1, 'Unit', null, 'Baik', null],
            ['Tangerang', 'Kantor Tangerang', 'Kabel FO', 'Fiberhome', 'Drop Cable 1 Core', null, 2000, 'Meter', 500, null, null],
            ['Tangerang', 'Kantor Tangerang', 'LAN USB Adaptor', 'TP-Link', 'UE300', null, 6, 'Unit', null, null, null],
            ['Cikarang', 'Kantor Cikarang', 'Switch', 'Cisco', 'CBS250-24T', 'CKR-SW-001', 1, 'Unit', null, 'Baik', null],
            ['Bandung', 'Kantor Bandung', 'Access Point', 'Ubiquiti', 'UniFi U6-Lite', 'BDG-AP-001', 1, 'Unit', null, 'Baru', null],
            ['Bandung', 'Kantor Bandung', 'Sepatu Safety', 'Cheetah', '7111H', null, 3, 'Unit', null, 'Baik', '42'],
            ['Mojokerto', 'Kantor Mojokerto', 'Splicer', 'Fujikura', '90S', 'MJK-SP-001', 1, 'Unit', null, 'Baik', null],
            ['Solo', 'Kantor Solo', 'Full Body Harness', 'Krisbow', 'KW-FBH', null, 2, 'Unit', null, 'Baik', 'L'],
            ['Solo', 'Kantor Solo', 'OTDR', 'EXFO', 'MaxTester 710', 'SLO-OT-001', 1, 'Unit', null, 'Rusak', null],
        ];

        foreach ($rows as [$wilayah, $lokasi, $sub, $merek, $type, $sn, $qty, $unit, $min, $kondisi, $ukuran]) {
            $region = Region::where('name', $wilayah)->firstOrFail();
            $asset = Asset::create([
                'sub_category_id' => SubCategory::where('name', $sub)->firstOrFail()->id,
                'brand' => $merek, 'type' => $type, 'serial_number' => $sn, 'quantity' => 0, 'unit' => $unit,
                'min_stock' => $min, 'item_condition' => $kondisi, 'size' => $ukuran,
                'status' => SubCategory::where('name', $sub)->first()->category->uses_status ? (str_contains($lokasi, 'Gudang') ? 'Stock' : ($sn === 'CKR-SW-001' ? 'Idle' : 'Installed')) : null,
                'location_id' => Location::where('region_id', $region->id)->where('name', $lokasi)->firstOrFail()->id,
                'manager_id' => User::where('role', 'admin')->where('region_id', $region->id)->firstOrFail()->id,
                'notes' => 'Data contoh',
            ]);
            StockService::apply($asset, 'Masuk', $qty, $day, 'Stok awal', $super);
        }

        // Contoh mutasi
        $find = fn (string $sub, string $wilayah) => Asset::whereHas('subCategory', fn ($q) => $q->where('name', $sub))
            ->whereHas('location', fn ($q) => $q->whereHas('region', fn ($r) => $r->where('name', $wilayah)))->firstOrFail();

        StockService::apply($find('Kabel UTP Cat6', 'Jakarta'), 'Keluar', 60, now()->subDays(10)->toDateString(), 'Pemasangan Access Point gedung B', $super);
        StockService::apply($find('Konektor RJ45 Cat6', 'Jakarta'), 'Masuk', 50, now()->subDays(7)->toDateString(), 'Pembelian tambahan', $super);
        StockService::apply($find('Patch Cord', 'Bekasi'), 'Keluar', 5, now()->subDays(3)->toDateString(), 'Perbaikan jaringan lantai 2', $super);
        StockService::apply($find('Kabel FO', 'Tangerang'), 'Keluar', 300, now()->subDays(2)->toDateString(), 'Penarikan kabel ke pelanggan baru', $super);
        StockService::apply($find('Helm Safety', 'Bekasi'), 'Keluar', 1, now()->subDay()->toDateString(), 'Dipakai teknisi lapangan', $super);
    }
}
