<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $t) {
            $t->boolean('uses_status')->default(false)->after('uses_photo');
        });
        Schema::table('assets', function (Blueprint $t) {
            // Installed = terpasang di lokasi, Idle = ada di lokasi tetapi tidak terpasang/dipakai, Stock = persediaan di gudang
            $t->enum('status', ['Installed', 'Idle', 'Stock'])->nullable()->after('item_condition');
        });
        DB::table('categories')->where('name', 'Network Devices')->update(['uses_status' => true]);
        // Data yang sudah ada diberi Stock sebagai awal; ubah lewat Edit asset sesuai kondisi sebenarnya
        $ids = DB::table('sub_categories as s')->join('categories as c', 'c.id', '=', 's.category_id')->where('c.uses_status', true)->pluck('s.id');
        DB::table('assets')->whereIn('sub_category_id', $ids)->update(['status' => 'Stock']);
    }

    public function down(): void
    {
        Schema::table('assets', fn (Blueprint $t) => $t->dropColumn('status'));
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn('uses_status'));
    }
};
