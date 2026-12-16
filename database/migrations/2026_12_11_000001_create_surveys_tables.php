<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('surveys', function (Blueprint $t) {
            $t->id();
            $t->foreignId('location_id')->constrained('locations');
            $t->foreignId('uploaded_by')->constrained('users');
            $t->string('title', 200);
            $t->date('survey_date');
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['location_id', 'survey_date']);
            $t->index('uploaded_by');
        });
        Schema::create('survey_files', function (Blueprint $t) {
            $t->id();
            $t->foreignId('survey_id')->constrained('surveys')->cascadeOnDelete();
            $t->string('original_name', 200);
            $t->string('path', 300);
            $t->string('mime_type', 120)->default('application/octet-stream');
            $t->unsignedInteger('size_bytes')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_files');
        Schema::dropIfExists('surveys');
    }
};
