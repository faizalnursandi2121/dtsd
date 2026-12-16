<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
            $t->boolean('uses_serial')->default(false);
            $t->boolean('uses_condition')->default(false);
            $t->boolean('uses_unit')->default(false);
            $t->boolean('uses_min_stock')->default(false);
            $t->boolean('uses_size')->default(false);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('sub_categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained('categories');
            $t->string('name', 100);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['category_id', 'name'], 'uq_sub');
        });

        Schema::create('assets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sub_category_id')->constrained('sub_categories');
            $t->string('brand', 100);
            $t->string('type', 100)->default('-');
            $t->string('serial_number', 100)->nullable();
            $t->unsignedInteger('quantity')->default(0);
            $t->enum('unit', ['Unit', 'Pack', 'Pcs', 'Meter', 'Box', 'Roll'])->default('Unit');
            $t->unsignedInteger('min_stock')->nullable();
            $t->enum('item_condition', ['Baru', 'Baik', 'Rusak'])->nullable();
            $t->string('size', 20)->nullable();
            $t->foreignId('location_id')->constrained('locations');
            $t->foreignId('manager_id')->constrained('users');
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
            // Unik hanya untuk data yang belum dihapus; NULL boleh berulang
            $t->string('serial_active', 100)->nullable()
                ->storedAs('IF(deleted_at IS NULL, serial_number, NULL)')->unique('uq_serial');
            $t->index(['sub_category_id', 'brand', 'type', 'unit'], 'idx_group');
            $t->index(['manager_id', 'location_id'], 'idx_scope');
        });
        DB::statement('ALTER TABLE assets ADD CONSTRAINT chk_serial_qty CHECK (serial_number IS NULL OR quantity <= 1)');
        DB::statement("ALTER TABLE assets ADD CONSTRAINT chk_serial_blank CHECK (serial_number IS NULL OR serial_number <> '')");

        Schema::create('stock_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained('assets');
            $t->enum('type', ['Masuk', 'Keluar']);
            $t->unsignedInteger('quantity');
            $t->date('trx_date');
            $t->foreignId('location_id')->constrained('locations');
            $t->foreignId('manager_id')->constrained('users');
            $t->unsignedInteger('stock_before');
            $t->unsignedInteger('stock_after');
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamp('voided_at')->nullable();
            $t->foreignId('voided_by')->nullable()->constrained('users');
            $t->string('void_reason')->nullable();
            $t->timestamps();
            $t->index(['trx_date', 'type'], 'idx_trx');
        });
        DB::statement('ALTER TABLE stock_transactions ADD CONSTRAINT chk_trx_qty CHECK (quantity > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transactions');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('sub_categories');
        Schema::dropIfExists('categories');
    }
};
