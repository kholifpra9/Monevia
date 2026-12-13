<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('savings_funds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->bigInteger('target_amount')->default(0);
            $table->bigInteger('monthly_contribution_target')->default(0);
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'name']);
        });

        DB::statement('ALTER TABLE savings_funds ADD CONSTRAINT savings_funds_amounts_check
            CHECK (target_amount >= 0 AND monthly_contribution_target >= 0)');
        DB::statement("ALTER TABLE savings_funds ADD CONSTRAINT savings_funds_status_check
            CHECK (status IN ('active','archived'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_funds');
    }
};