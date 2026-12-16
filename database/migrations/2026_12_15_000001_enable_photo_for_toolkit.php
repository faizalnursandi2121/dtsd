<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Mengaktifkan upload foto bukti audit untuk kategori Toolkit (seperti APD). */
return new class extends Migration {
    public function up(): void
    {
        DB::table('categories')->where('name', 'Toolkit')->update(['uses_photo' => true]);
    }

    public function down(): void
    {
        DB::table('categories')->where('name', 'Toolkit')->update(['uses_photo' => false]);
    }
};
