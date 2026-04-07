<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            // Drop the existing FK constraint first
            $table->dropForeign(['program_id']);
            $table->dropIndex(['program_id']);

            // Re-add as nullable
            $table->foreignId('program_id')
                ->nullable()
                ->change();

            $table->foreign('program_id')
                ->references('id')
                ->on('programs')
                ->restrictOnDelete();

            $table->index('program_id');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropForeign(['program_id']);
            $table->dropIndex(['program_id']);

            $table->foreignId('program_id')
                ->nullable(false)
                ->change();

            $table->foreign('program_id')
                ->references('id')
                ->on('programs')
                ->restrictOnDelete();

            $table->index('program_id');
        });
    }
};
