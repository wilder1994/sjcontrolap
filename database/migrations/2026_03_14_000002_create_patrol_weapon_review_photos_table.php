<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patrol_weapon_review_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_weapon_review_id')->constrained()->cascadeOnDelete();
            $table->foreignId('file_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->timestamps();

            $table->unique(['patrol_weapon_review_id', 'description'], 'patrol_weapon_review_description_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrol_weapon_review_photos');
    }
};
