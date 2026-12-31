<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pm_templates', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('type', 10); // harian | bulanan
            $t->text('description')->nullable();
            $t->json('config')->nullable(); // {"hide":{form:[indeks bagian]},"extra":{form:[item tambahan]}}
            $t->boolean('is_active')->default(true); // tampil untuk Admin
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['type', 'is_active']);
        });

        Schema::create('pm_template_locations', function (Blueprint $t) {
            $t->foreignId('pm_template_id')->constrained('pm_templates')->cascadeOnDelete();
            $t->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $t->primary(['pm_template_id', 'location_id']);
        });

        Schema::table('pm_reports', function (Blueprint $t) {
            $t->foreignId('pm_template_id')->nullable()->after('pm_schedule_id')->constrained('pm_templates')->nullOnDelete();
            $t->string('template_name', 150)->nullable()->after('pm_template_id');
            $t->json('template_config')->nullable()->after('template_name'); // salinan konfigurasi saat laporan dibuat
        });

        foreach (['harian' => 'Standar PM Harian (lengkap)', 'bulanan' => 'Standar PM Bulanan (lengkap)'] as $type => $name) {
            DB::table('pm_templates')->insert([
                'name' => $name, 'type' => $type, 'description' => 'Template bawaan: seluruh bagian form dan dokumentasi sesuai form Sekolah Rakyat.',
                'config' => json_encode(new \stdClass), 'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('pm_reports', function (Blueprint $t) {
            $t->dropConstrainedForeignId('pm_template_id');
            $t->dropColumn(['template_name', 'template_config']);
        });
        Schema::dropIfExists('pm_template_locations');
        Schema::dropIfExists('pm_templates');
    }
};
