<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patrol_guard_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guard_name');
            $table->string('guard_document')->nullable();
            $table->foreignId('guard_photo_file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->foreignId('guard_signature_file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->foreignId('supervisor_signature_file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->string('supervisor_document')->nullable();
            $table->text('remarks')->nullable();
            $table->dateTime('reviewed_at');
            $table->timestamps();

            $table->index(['patrol_visit_id', 'reviewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrol_guard_reviews');
    }
};
