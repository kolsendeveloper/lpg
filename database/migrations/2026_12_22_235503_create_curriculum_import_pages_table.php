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
        Schema::create('curriculum_import_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained('curriculum_imports')->cascadeOnDelete();
            $table->unsignedSmallInteger('page_number');
            $table->longText('extracted_text')->nullable();
            $table->string('image_path')->nullable();
            $table->unsignedSmallInteger('row_count')->default(0);
            $table->string('status')->default('queued');
            $table->text('problems')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['import_id', 'page_number']);
            $table->index(['import_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('curriculum_import_pages');
    }
};
