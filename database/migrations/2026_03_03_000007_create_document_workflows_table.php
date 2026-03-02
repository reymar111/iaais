<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_workflows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->enum('from_status', [
                'draft',
                'submitted',
                'returned_by_chair',
                'approved_by_chair',
                'transmitted',
                'returned_by_dean',
                'accepted',
            ])->nullable();
            $table->enum('to_status', [
                'draft',
                'submitted',
                'returned_by_chair',
                'approved_by_chair',
                'transmitted',
                'returned_by_dean',
                'accepted',
            ]);
            $table->string('action');
            $table->foreignId('acted_by')->constrained('users')->restrictOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_workflows');
    }
};
