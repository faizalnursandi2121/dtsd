<?php

namespace Database\Seeders;

use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /** Password awal semua akun contoh. Wajib diganti saat login pertama. */
    public const PASSWORD_AWAL = 'Admin#12345';

    public function run(): void
    {
        User::updateOrCreate(['email' => 'super@dtsd.local'], [
            'name' => 'Super Admin', 'password' => self::PASSWORD_AWAL, 'role' => 'super_admin',
            'region_id' => null, 'is_active' => true, 'must_change_password' => true,
        ]);

        foreach (Region::orderBy('id')->get() as $region) {
            $admin = User::updateOrCreate(['email' => 'admin.'.strtolower($region->name).'@dtsd.local'], [
                'name' => 'Admin '.$region->name, 'password' => self::PASSWORD_AWAL, 'role' => 'admin',
                'region_id' => $region->id, 'is_active' => true, 'must_change_password' => true,
            ]);
            // Contoh: setiap Admin mengelola semua lokasi di wilayahnya.
            $admin->locations()->sync(\App\Models\Location::where('region_id', $region->id)->pluck('id'));
        }
    }
}
