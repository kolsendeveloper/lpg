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
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('week_id')->constrained()->cascadeOnDelete();
            $table->string('day');
            $table->unsignedInteger('minutes');
            $table->json('objectives')->nullable();
            $table->text('starter')->nullable();
            $table->text('main')->nullable();
            $table->text('plenary')->nullable();
            $table->text('support')->nullable();
            $table->text('challenge')->nullable();
            $table->text('assessment')->nullable();
            $table->text('homework')->nullable();
            $table->json('extra')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lessons');
    }
};
