<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patrol_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_shift_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->dateTime('arrived_at');
            $table->dateTime('departed_at')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('address_snapshot')->nullable();
            $table->text('general_notes')->nullable();
            $table->text('vulnerabilities')->nullable();
            $table->timestamps();

            $table->index(['patrol_shift_id', 'arrived_at']);
            $table->index(['post_id', 'arrived_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrol_visits');
    }
};
