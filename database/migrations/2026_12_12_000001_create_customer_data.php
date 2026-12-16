<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $t) {
            $t->text('address')->nullable()->after('name');
        });
        Schema::create('customer_contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $t->string('name', 120);
            $t->string('position', 120)->nullable();
            $t->string('phone', 50)->nullable();
            $t->string('email', 150)->nullable();
            $t->timestamps();
        });
        Schema::create('service_fields', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('customer_services', function (Blueprint $t) {
            $t->id();
            $t->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $t->string('name', 150);
            $t->string('bandwidth', 80)->nullable();
            $t->json('details')->nullable(); // {id_service_field: nilai}
            $t->timestamps();
        });
        $now = now();
        foreach (['ID Layanan / CID', 'Media Akses', 'IP Address', 'Tanggal Aktif', 'Keterangan'] as $i => $n) {
            DB::table('service_fields')->insert(['name' => $n, 'sort_order' => ($i + 1) * 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_services');
        Schema::dropIfExists('service_fields');
        Schema::dropIfExists('customer_contacts');
        Schema::table('locations', fn (Blueprint $t) => $t->dropColumn('address'));
    }
};
