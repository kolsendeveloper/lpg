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
        Schema::create('curriculum_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_id')->constrained()->cascadeOnDelete();
            $table->string('strand');
            $table->string('sub_strand')->nullable();
            $table->string('type');
            $table->string('parent_code')->nullable();
            $table->string('code');
            $table->text('description');
            $table->unsignedInteger('source_page')->nullable();
            $table->timestamps();
            $table->unique(['curriculum_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('curriculum_items');
    }
};
