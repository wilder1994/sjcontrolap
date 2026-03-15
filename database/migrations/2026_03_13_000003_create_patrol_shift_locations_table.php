<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patrol_shift_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_shift_id')->constrained()->cascadeOnDelete();
            $table->dateTime('recorded_at');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('accuracy', 8, 2)->nullable();
            $table->string('source')->default('device');
            $table->timestamps();

            $table->index(['patrol_shift_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrol_shift_locations');
    }
};
