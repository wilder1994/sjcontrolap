<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patrol_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patrol_motorcycle_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('open');
            $table->dateTime('started_at');
            $table->dateTime('ends_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->string('supervisor_document')->nullable();
            $table->json('supervisor_checklist')->nullable();
            $table->json('motorcycle_daily_checklist')->nullable();
            $table->unsignedInteger('start_odometer')->nullable();
            $table->unsignedInteger('end_odometer')->nullable();
            $table->unsignedInteger('last_maintenance_odometer')->nullable();
            $table->foreignId('start_odometer_photo_file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->foreignId('end_odometer_photo_file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->decimal('start_latitude', 10, 7)->nullable();
            $table->decimal('start_longitude', 10, 7)->nullable();
            $table->decimal('end_latitude', 10, 7)->nullable();
            $table->decimal('end_longitude', 10, 7)->nullable();
            $table->text('handover_notes')->nullable();
            $table->text('closing_notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('started_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrol_shifts');
    }
};
