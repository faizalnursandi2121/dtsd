<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pm_schedules', function (Blueprint $t) {
            $t->timestamp('seen_at')->nullable()->after('result_notes'); // kapan teknisi melihat jadwal baru
        });
    }

    public function down(): void
    {
        Schema::table('pm_schedules', fn (Blueprint $t) => $t->dropColumn('seen_at'));
    }
};
