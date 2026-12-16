<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pengaman: menambah kolom section_no bila belum ada (mis. migrasi lama tercatat selesai tetapi kolomnya tidak terbentuk). */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('checklist_items', 'section_no')) {
            Schema::table('checklist_items', function (Blueprint $t) {
                $t->unsignedSmallInteger('section_no')->nullable()->after('section');
            });
        }
    }

    public function down(): void
    {
    }
};
