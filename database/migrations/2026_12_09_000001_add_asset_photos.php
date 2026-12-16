<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $t) {
            $t->boolean('uses_photo')->default(false)->after('uses_size');
        });
        // Foto bukti pengecekan (audit) dipakai untuk kategori Alat Pelindung Diri.
        DB::table('categories')->where('name', 'like', 'Alat Pelindung Diri%')->update(['uses_photo' => true]);

        Schema::create('asset_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $t->string('path');
            $t->string('original_name', 255)->nullable();
            $t->string('caption', 200)->nullable();
            $t->date('taken_on');
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['asset_id', 'taken_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_photos');
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn('uses_photo'));
    }
};
