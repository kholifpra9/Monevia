<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('budget_period_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('budget_period_id')->constrained('budget_periods')->restrictOnDelete();
            $table->foreignUuid('category_id')->constrained('categories')->restrictOnDelete();
            $table->bigInteger('budget_amount_snapshot');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['budget_period_id', 'category_id']);
        });

        DB::statement('ALTER TABLE budget_period_items ADD CONSTRAINT budget_period_items_amount_check CHECK (budget_amount_snapshot > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_period_items');
    }
};