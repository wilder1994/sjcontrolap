<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patrol_visit_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('weapon_id')->nullable()->constrained()->nullOnDelete();
            $table->string('task_type');
            $table->string('subject_scope');
            $table->string('frequency')->default('monthly');
            $table->string('period_key')->nullable();
            $table->string('status')->nullable();
            $table->json('checklist_answers')->nullable();
            $table->json('metadata')->nullable();
            $table->text('findings')->nullable();
            $table->text('recommendations')->nullable();
            $table->dateTime('completed_at');
            $table->timestamps();

            $table->index(['post_id', 'task_type', 'period_key']);
            $table->index(['worker_id', 'task_type', 'period_key']);
            $table->index(['weapon_id', 'task_type', 'period_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrol_visit_tasks');
    }
};
