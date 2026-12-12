<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('budget_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();

            $table->index('user_id');
        });

        // MVP: satu rencana aktif per user
        DB::statement('CREATE UNIQUE INDEX budget_plans_one_active_per_user
            ON budget_plans (user_id) WHERE is_active = true');
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_plans');
    }
};