<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Nomor paket/area sesuai Work Instruction, agar checklist yang hanya memuat sebagian paket tetap bernomor sama
        Schema::table('checklist_items', function (Blueprint $t) {
            $t->unsignedSmallInteger('section_no')->nullable()->after('section');
        });
    }

    public function down(): void
    {
        Schema::table('checklist_items', fn (Blueprint $t) => $t->dropColumn('section_no'));
    }
};
