<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patrol_motorcycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('plate')->unique();
            $table->string('brand');
            $table->string('line')->nullable();
            $table->string('model')->nullable();
            $table->string('color')->nullable();
            $table->string('cylinder_capacity')->nullable();
            $table->string('internal_code')->nullable();
            $table->date('soat_expires_at')->nullable();
            $table->date('technical_review_expires_at')->nullable();
            $table->foreignId('ownership_card_file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->foreignId('soat_file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->foreignId('technical_review_file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['assigned_user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrol_motorcycles');
    }
};
