<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pm_reports', function (Blueprint $t) {
            $t->id();
            $t->string('type', 10);                       // harian | bulanan
            $t->foreignId('location_id')->constrained('locations');
            $t->string('period_key', 10);                 // harian: YYYY-MM-DD, bulanan: YYYY-MM
            $t->date('report_date');
            $t->foreignId('pm_schedule_id')->nullable()->constrained('pm_schedules')->nullOnDelete();
            $t->foreignId('created_by')->constrained('users');
            $t->string('status', 10)->default('Draft');   // Draft | Final
            $t->json('form_data')->nullable();            // isian Form PM
            $t->json('doc_data')->nullable();             // isian Form Dokumentasi
            $t->timestamp('finalized_at')->nullable();
            $t->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['type', 'location_id', 'period_key']);
            $t->index(['location_id', 'report_date']);
        });

        Schema::create('pm_report_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pm_report_id')->constrained('pm_reports')->cascadeOnDelete();
            $t->string('slot', 60);
            $t->string('path');
            $t->string('original_name')->nullable();
            $t->string('mime', 60)->default('image/jpeg');
            $t->unsignedInteger('size')->default(0);
            $t->unsignedSmallInteger('width')->default(0);
            $t->unsignedSmallInteger('height')->default(0);
            $t->foreignId('uploaded_by')->constrained('users');
            $t->timestamps();
            $t->unique(['pm_report_id', 'slot']);
        });

        // Alur lama (laporan diunggah + approval) diganti Form PM Bulanan: rapikan status lama.
        DB::table('pm_schedules')->where('status', 'Menunggu Approval')->update(['status' => 'Selesai', 'realized_date' => DB::raw('COALESCE(realized_date, planned_date)')]);
        DB::table('pm_schedules')->whereIn('status', ['Pending', 'Ditolak'])->update(['status' => 'Terjadwal']);
    }

    public function down(): void
    {
        Schema::dropIfExists('pm_report_photos');
        Schema::dropIfExists('pm_reports');
    }
};
