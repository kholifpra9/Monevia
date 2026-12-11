<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('financial_periods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('cycle_setting_id')->constrained('financial_cycle_settings')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('open');
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'start_date']);
            $table->index(['user_id', 'start_date', 'end_date']);
        });

        DB::statement("ALTER TABLE financial_periods ADD CONSTRAINT financial_periods_range_check
            CHECK (end_date >= start_date)");
        DB::statement("ALTER TABLE financial_periods ADD CONSTRAINT financial_periods_status_check
            CHECK (status IN ('open','closed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_periods');
    }
};
