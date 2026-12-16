<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RegionSeeder::class,
            CategorySeeder::class,
            UserSeeder::class,
            AssetSeeder::class,
            EmployeeSeeder::class,
            WorkInstructionSeeder::class,
        ]);
    }
}
