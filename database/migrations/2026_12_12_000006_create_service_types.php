<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('service_types', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::table('service_fields', function (Blueprint $t) {
            $t->dropUnique(['name']);
        });
        Schema::table('service_fields', function (Blueprint $t) {
            $t->foreignId('service_type_id')->nullable()->after('id')->constrained('service_types')->cascadeOnDelete();
            $t->string('field_type', 20)->default('text')->after('name'); // text, number, date, textarea, select
            $t->text('options')->nullable()->after('field_type');          // pilihan (satu per baris) untuk tipe select
        });
        Schema::table('customer_services', function (Blueprint $t) {
            $t->foreignId('service_type_id')->nullable()->after('location_id')->constrained('service_types')->nullOnDelete();
        });

        // Data lama: semua layanan yang sudah ada dikelompokkan ke jenis "Umum" (field lama + Bandwidth)
        $now = now();
        $umum = DB::table('service_types')->insertGetId(['name' => 'Umum', 'sort_order' => 0, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('service_fields')->whereNull('service_type_id')->update(['service_type_id' => $umum]);
        $bw = DB::table('service_fields')->insertGetId(['service_type_id' => $umum, 'name' => 'Bandwidth', 'field_type' => 'text', 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        foreach (DB::table('customer_services')->get() as $s) {
            $det = $s->details ? (json_decode($s->details, true) ?: []) : [];
            if (filled($s->bandwidth)) {
                $det[(string) $bw] = $s->bandwidth;
            }
            DB::table('customer_services')->where('id', $s->id)->update(['service_type_id' => $umum, 'details' => $det ? json_encode($det) : null]);
        }
        Schema::table('service_fields', function (Blueprint $t) {
            $t->unique(['service_type_id', 'name'], 'uq_field_per_type');
        });
    }

    public function down(): void
    {
        Schema::table('customer_services', fn (Blueprint $t) => $t->dropConstrainedForeignId('service_type_id'));
        Schema::table('service_fields', function (Blueprint $t) {
            $t->dropUnique('uq_field_per_type');
            $t->dropConstrainedForeignId('service_type_id');
            $t->dropColumn(['field_type', 'options']);
        });
        Schema::dropIfExists('service_types');
    }
};
