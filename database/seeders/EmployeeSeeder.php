<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Location;
use Illuminate\Database\Seeder;

/** Data karyawan contoh (nama dan nomor fiktif). */
class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        // NRP, nama, jabatan, lokasi, status
        $rows = [
            ['10001', 'Andi Pratama', 'SD Manager', 'Kantor Pusat Jakarta', 'Aktif'],
            ['10002', 'Budi Santoso', 'SD Supervisor', 'POP Jakarta Pusat', 'Aktif'],
            ['10003', 'Citra Lestari', 'SD Staff', 'Gudang Jakarta', 'Aktif'],
            ['10004', 'Dedi Kurniawan', 'SD Coordinator', 'Kantor Bekasi', 'Aktif'],
            ['10005', 'Eka Wulandari', 'SD Staff', 'POP Bekasi Barat', 'Nonaktif'],
            ['10006', 'Fajar Nugroho', 'SD Supervisor', 'Kantor Tangerang', 'Aktif'],
            ['10007', 'Gita Permata', 'SD Staff', 'POP Tangerang Selatan', 'Aktif'],
            ['10008', 'Hendra Wijaya', 'SD Coordinator', 'Kantor Cikarang', 'Aktif'],
            ['10009', 'Indah Safitri', 'SD Staff', 'POP Cikarang Pusat', 'Aktif'],
            ['10010', 'Joko Susilo', 'SD Supervisor', 'Kantor Bandung', 'Aktif'],
            ['10011', 'Kartika Dewi', 'SD Staff', 'POP Bandung Kota', 'Nonaktif'],
            ['10012', 'Lukman Hakim', 'SD Coordinator', 'Kantor Mojokerto', 'Aktif'],
            ['10013', 'Maya Anggraini', 'SD Supervisor', 'Kantor Solo', 'Aktif'],
            ['10014', 'Nanda Firmansyah', 'SD Staff', 'POP Solo Kota', 'Aktif'],
        ];
        foreach ($rows as $i => [$nrp, $nama, $jabatan, $lokasi, $status]) {
            Employee::updateOrCreate(['nrp' => $nrp], [
                'full_name' => $nama,
                'job_title' => $jabatan,
                'whatsapp' => '08120000'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'email' => 'karyawan'.$nrp.'@dtsd.local',
                'location_id' => Location::where('name', $lokasi)->firstOrFail()->id,
                'status' => $status,
            ]);
        }
    }
}
