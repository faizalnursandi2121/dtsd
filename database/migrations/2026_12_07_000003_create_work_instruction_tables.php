<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('work_instructions', function (Blueprint $t) {
            $t->id();
            $t->string('title', 200);
            $t->string('category', 100);
            $t->text('description')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('wi_steps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('work_instruction_id')->constrained('work_instructions')->cascadeOnDelete();
            $t->unsignedInteger('position');
            $t->string('description', 500);
            $t->timestamps();
            $t->index(['work_instruction_id', 'position'], 'idx_step');
        });

        Schema::create('wi_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('work_instruction_id')->constrained('work_instructions')->cascadeOnDelete();
            $t->string('original_name');
            $t->string('path');
            $t->string('mime_type', 100);
            $t->unsignedBigInteger('size_bytes');
            $t->timestamps();
        });

        // Checklist terisi menyimpan salinan judul dan langkah agar tidak berubah saat WI diedit
        Schema::create('checklists', function (Blueprint $t) {
            $t->id();
            $t->foreignId('work_instruction_id')->constrained('work_instructions');
            $t->foreignId('user_id')->constrained('users');
            $t->string('title', 200);
            $t->string('officer_name', 150);
            $t->date('check_date');
            $t->foreignId('location_id')->constrained('locations');
            $t->enum('status', ['Draf', 'Selesai'])->default('Draf');
            $t->timestamps();
        });

        Schema::create('checklist_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('checklist_id')->constrained('checklists')->cascadeOnDelete();
            $t->unsignedInteger('position');
            $t->string('step_text', 500);
            $t->enum('result', ['OK', 'NOK'])->nullable();
            $t->string('note', 500)->nullable();
            $t->unique(['checklist_id', 'position'], 'uq_item');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_items');
        Schema::dropIfExists('checklists');
        Schema::dropIfExists('wi_attachments');
        Schema::dropIfExists('wi_steps');
        Schema::dropIfExists('work_instructions');
    }
};
