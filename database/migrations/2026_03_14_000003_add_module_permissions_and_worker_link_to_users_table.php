<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('worker_id')->nullable()->after('responsibility_level_id')->constrained()->nullOnDelete();
            $table->json('module_permissions')->nullable()->after('worker_id');
            $table->index('worker_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['worker_id']);
            $table->dropIndex(['worker_id']);
            $table->dropColumn(['worker_id', 'module_permissions']);
        });
    }
};
