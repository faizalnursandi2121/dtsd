<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->string('nrp', 30)->unique();
            $t->string('full_name', 150);
            $t->string('whatsapp', 20);
            $t->string('email', 190);
            $t->foreignId('location_id')->constrained('locations');
            $t->enum('status', ['Aktif', 'Nonaktif'])->default('Aktif');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
