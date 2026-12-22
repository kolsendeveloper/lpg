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
        Schema::create('curriculum_import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained('curriculum_imports')->cascadeOnDelete();
            $table->string('strand')->nullable();
            $table->string('sub_strand')->nullable();
            $table->string('type')->nullable();
            $table->string('parent_code')->nullable();
            $table->string('code')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('source_page')->nullable();
            $table->string('status')->default('pending');
            $table->text('problems')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('curriculum_import_rows');
    }
};
