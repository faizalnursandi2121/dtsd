<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $t) {
            $t->unsignedTinyInteger('pm_interval_months')->nullable()->after('is_active'); // 1 = tiap bulan, 3 = tiap 3 bulan
        });
        Schema::create('pm_schedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('location_id')->constrained('locations');
            $t->foreignId('assigned_to')->constrained('users');
            $t->foreignId('created_by')->constrained('users');
            $t->date('scheduled_date');          // tanggal awal dari Super Admin
            $t->date('planned_date');            // tanggal rencana berlaku (berubah bila dijadwalkan ulang)
            $t->string('status', 20)->default('Terjadwal'); // Terjadwal, Selesai, Dibatalkan
            $t->date('realized_date')->nullable();
            $t->unsignedSmallInteger('reschedule_count')->default(0);
            $t->text('notes')->nullable();
            $t->text('result_notes')->nullable();
            $t->timestamps();
            $t->index(['location_id', 'planned_date']);
            $t->index(['assigned_to', 'status']);
        });
        Schema::create('pm_reschedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pm_schedule_id')->constrained('pm_schedules')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users');
            $t->date('from_date');
            $t->date('to_date');
            $t->string('reason', 500);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pm_reschedules');
        Schema::dropIfExists('pm_schedules');
        Schema::table('locations', fn (Blueprint $t) => $t->dropColumn('pm_interval_months'));
    }
};
