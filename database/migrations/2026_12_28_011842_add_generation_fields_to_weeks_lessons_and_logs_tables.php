<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weeks', function (Blueprint $table) {
            $table->string('source')->default('manual');
            $table->unsignedInteger('lesson_count_estimate')->nullable();
            $table->unsignedInteger('uploaded_row_number')->nullable();
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->boolean('is_ai_generated')->default(false);
        });

        Schema::table('generation_logs', function (Blueprint $table) {
            $table->unsignedInteger('cost_cents')->default(0);
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('generation_logs', function (Blueprint $table) {
            $table->dropColumn(['cost_cents', 'target_type', 'target_id']);
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->dropColumn('is_ai_generated');
        });

        Schema::table('weeks', function (Blueprint $table) {
            $table->dropColumn(['source', 'lesson_count_estimate', 'uploaded_row_number']);
        });
    }
};
