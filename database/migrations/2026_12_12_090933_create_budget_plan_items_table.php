<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('budget_plan_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('budget_plan_id')->constrained('budget_plans')->restrictOnDelete();
            $table->foreignUuid('category_id')->constrained('categories')->restrictOnDelete();
            $table->bigInteger('budget_amount');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['budget_plan_id', 'category_id']);
        });

        DB::statement('ALTER TABLE budget_plan_items ADD CONSTRAINT budget_plan_items_amount_check CHECK (budget_amount > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_plan_items');
    }
};