<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('locations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('region_id')->constrained('regions');
            $t->string('name', 150);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['region_id', 'name'], 'uq_location');
        });

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('email', 190)->unique();
            $t->string('password');
            $t->enum('role', ['super_admin', 'admin'])->default('admin');
            $t->foreignId('region_id')->nullable()->constrained('regions');
            $t->boolean('is_active')->default(true);
            $t->boolean('must_change_password')->default(false);
            $t->rememberToken();
            $t->timestamps();
        });
        DB::statement("ALTER TABLE users ADD CONSTRAINT chk_admin_region CHECK (role = 'super_admin' OR region_id IS NOT NULL)");

        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });

        Schema::create('password_reset_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users');
            $t->enum('status', ['menunggu', 'selesai', 'ditolak'])->default('menunggu');
            $t->foreignId('handled_by')->nullable()->constrained('users');
            $t->timestamp('handled_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_requests');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('regions');
    }
};
