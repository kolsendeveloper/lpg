<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('weeks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->date('week_ending')->nullable();
            $table->string('topic')->nullable();
            $table->json('keywords')->nullable();
            $table->json('resources')->nullable();
            $table->text('summary')->nullable();
            $table->text('teacher_note')->nullable();
            $table->timestamps();
            $table->unique(['term_id', 'number']);
        });

        Schema::create('curriculum_item_week', function (Blueprint $table) {
            $table->foreignId('week_id')->constrained()->cascadeOnDelete();
            $table->foreignId('curriculum_item_id')->constrained()->cascadeOnDelete();
            $table->primary(['week_id', 'curriculum_item_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('curriculum_item_week');
        Schema::dropIfExists('weeks');
    }
};
