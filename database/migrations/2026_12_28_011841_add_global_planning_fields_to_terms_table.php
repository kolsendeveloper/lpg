<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('terms', function (Blueprint $table) {
            $table->foreignId('academic_year_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('parent_term_id')->nullable()->constrained('terms')->restrictOnDelete();
            $table->string('name')->nullable()->after('id');
            $table->date('end_date')->nullable();
            $table->string('scheme_source')->default('generated');
            $table->string('scheme_status')->nullable();
            $table->string('scheme_file_path')->nullable();
            $table->string('scheme_original_filename')->nullable();
            $table->timestamp('scheme_uploaded_at')->nullable();
            $table->text('scheme_notes')->nullable();
        });

        Schema::table('terms', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->foreignId('profile_id')->nullable()->change();
            $table->foreignId('curriculum_id')->nullable()->change();
            $table->string('class')->nullable()->change();
            $table->date('start_date')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('terms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('academic_year_id');
            $table->dropConstrainedForeignId('parent_term_id');
            $table->dropColumn([
                'name',
                'end_date',
                'scheme_source',
                'scheme_status',
                'scheme_file_path',
                'scheme_original_filename',
                'scheme_uploaded_at',
                'scheme_notes',
            ]);
        });
    }
};
