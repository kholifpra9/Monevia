<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('budget_periods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('financial_period_id')->constrained('financial_periods')->restrictOnDelete();
            $table->foreignUuid('budget_plan_id')->constrained('budget_plans')->restrictOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['financial_period_id', 'budget_plan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_periods');
    }
};