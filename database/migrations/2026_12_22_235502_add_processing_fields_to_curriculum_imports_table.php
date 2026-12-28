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
        Schema::table('curriculum_imports', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('curriculum_id')->constrained()->nullOnDelete();
            $table->string('original_filename')->nullable()->after('file_path');
            $table->unsignedSmallInteger('page_start')->default(1)->after('status');
            $table->unsignedSmallInteger('page_end')->nullable()->after('page_start');
            $table->unsignedSmallInteger('page_count')->default(0)->after('page_end');
            $table->unsignedSmallInteger('processed_pages')->default(0)->after('page_count');
            $table->unsignedSmallInteger('total_chunks')->default(0)->after('processed_pages');
            $table->unsignedSmallInteger('completed_chunks')->default(0)->after('total_chunks');
            $table->text('error_message')->nullable()->after('notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('curriculum_imports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn([
                'original_filename',
                'page_start',
                'page_end',
                'page_count',
                'processed_pages',
                'total_chunks',
                'completed_chunks',
                'error_message',
            ]);
        });
    }
};
