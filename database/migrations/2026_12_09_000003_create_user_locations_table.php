<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lokasi yang boleh dikelola setiap Admin (Super Admin tidak memakai tabel ini: akses semua).
        Schema::create('user_locations', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $t->primary(['user_id', 'location_id']);
        });

        // Admin yang sudah ada tetap bisa bekerja: diberi semua lokasi di wilayahnya. Super Admin bisa mempersempit nanti.
        $rows = [];
        foreach (DB::table('users')->where('role', 'admin')->whereNotNull('region_id')->get(['id', 'region_id']) as $u) {
            foreach (DB::table('locations')->where('region_id', $u->region_id)->pluck('id') as $lid) {
                $rows[] = ['user_id' => $u->id, 'location_id' => $lid];
            }
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('user_locations')->insert($chunk);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_locations');
    }
};
