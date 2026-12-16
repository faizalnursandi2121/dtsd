<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pm_schedule_technicians', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pm_schedule_id')->constrained('pm_schedules')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users');
            $t->timestamp('seen_at')->nullable();
            $t->timestamps();
            $t->unique(['pm_schedule_id', 'user_id']);
        });
        // Jadwal lama: teknisi tunggal dipindahkan ke tabel pivot
        $now = now();
        foreach (DB::table('pm_schedules')->get(['id', 'assigned_to', 'seen_at']) as $s) {
            DB::table('pm_schedule_technicians')->insert(['pm_schedule_id' => $s->id, 'user_id' => $s->assigned_to, 'seen_at' => $s->seen_at, 'created_at' => $now, 'updated_at' => $now]);
        }
        Schema::table('pm_schedules', function (Blueprint $t) {
            $t->string('report_path', 500)->nullable()->after('result_notes');
            $t->string('report_name', 255)->nullable()->after('report_path');
            $t->string('report_mime', 120)->nullable()->after('report_name');
            $t->timestamp('submitted_at')->nullable()->after('report_mime');
            $t->unsignedBigInteger('submitted_by')->nullable()->after('submitted_at');
            $t->timestamp('reviewed_at')->nullable()->after('submitted_by');
            $t->unsignedBigInteger('reviewed_by')->nullable()->after('reviewed_at');
            $t->text('review_notes')->nullable()->after('reviewed_by');
        });
        // PM lama yang sudah berstatus Selesai dianggap sudah disetujui
        DB::table('pm_schedules')->where('status', 'Selesai')->update(['reviewed_at' => $now]);
    }

    public function down(): void
    {
        Schema::table('pm_schedules', fn (Blueprint $t) => $t->dropColumn(['report_path', 'report_name', 'report_mime', 'submitted_at', 'submitted_by', 'reviewed_at', 'reviewed_by', 'review_notes']));
        Schema::dropIfExists('pm_schedule_technicians');
    }
};
