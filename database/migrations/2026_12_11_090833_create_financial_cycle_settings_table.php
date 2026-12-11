<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('financial_cycle_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('cycle_type', 20);
            $table->smallInteger('anchor_day')->nullable();
            $table->date('effective_from');
            $table->string('timezone')->default('Asia/Jakarta');
            $table->string('cycle_label')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'effective_from']);
        });

        DB::statement("ALTER TABLE financial_cycle_settings ADD CONSTRAINT cycle_type_check
            CHECK (cycle_type IN ('calendar_monthly','payday','custom'))");
        DB::statement("ALTER TABLE financial_cycle_settings ADD CONSTRAINT cycle_anchor_check
            CHECK (
                (cycle_type = 'calendar_monthly' AND anchor_day IS NULL)
                OR (cycle_type IN ('payday','custom') AND anchor_day BETWEEN 1 AND 31)
            )");
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_cycle_settings');
    }
};