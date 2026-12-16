<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('work_instructions', function (Blueprint $t) {
            $t->string('doc_number', 50)->nullable()->after('category');
            $t->string('revision', 20)->nullable()->after('doc_number');
            $t->date('issued_on')->nullable()->after('revision');
            $t->string('department', 150)->nullable()->after('issued_on');
            $t->text('purpose')->nullable();
            $t->text('scope')->nullable();
            $t->text('responsibility')->nullable();
            $t->text('tools')->nullable();
            $t->text('definitions')->nullable();
        });
        Schema::table('wi_steps', function (Blueprint $t) {
            $t->string('section', 150)->nullable()->after('position');
            $t->string('title', 200)->nullable()->after('section');
            $t->string('parameter', 500)->nullable()->after('title');
        });
        Schema::table('checklists', function (Blueprint $t) {
            $t->text('conclusion')->nullable();
        });
        Schema::table('checklist_items', function (Blueprint $t) {
            $t->string('section', 150)->nullable()->after('position');
            $t->string('title', 200)->nullable()->after('section');
            $t->string('parameter', 500)->nullable()->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('checklist_items', fn (Blueprint $t) => $t->dropColumn(['section', 'title', 'parameter']));
        Schema::table('checklists', fn (Blueprint $t) => $t->dropColumn('conclusion'));
        Schema::table('wi_steps', fn (Blueprint $t) => $t->dropColumn(['section', 'title', 'parameter']));
        Schema::table('work_instructions', fn (Blueprint $t) => $t->dropColumn(['doc_number', 'revision', 'issued_on', 'department', 'purpose', 'scope', 'responsibility', 'tools', 'definitions']));
    }
};
