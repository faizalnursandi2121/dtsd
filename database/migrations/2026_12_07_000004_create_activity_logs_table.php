<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Hanya ditambah, tidak pernah diubah. region_id membatasi log yang dilihat Admin
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->string('user_name', 150);
            $t->string('action', 30);
            $t->string('subject_type', 50);
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('description', 500);
            // Tanpa foreign key: log tetap utuh walaupun wilayah dihapus
            $t->unsignedBigInteger('region_id')->nullable();
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['region_id', 'created_at'], 'idx_log');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
