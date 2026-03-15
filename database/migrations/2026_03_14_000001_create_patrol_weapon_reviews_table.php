<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patrol_weapon_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('weapon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('patrol_guard_review_id')->nullable()->constrained()->nullOnDelete();
            $table->json('weapon_snapshot');
            $table->string('review_status');
            $table->string('cleaning_status');
            $table->text('findings')->nullable();
            $table->text('recommendations')->nullable();
            $table->dateTime('reviewed_at');
            $table->timestamps();

            $table->index(['patrol_visit_id', 'reviewed_at']);
            $table->index(['weapon_id', 'reviewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrol_weapon_reviews');
    }
};
