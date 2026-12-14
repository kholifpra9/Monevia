<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('ledger_account_id')->constrained('ledger_accounts')->restrictOnDelete();
            $table->string('direction', 20);
            $table->string('contact_name');
            $table->bigInteger('original_amount');
            $table->date('loan_date');
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('outstanding');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique('ledger_account_id');
            $table->index(['user_id', 'direction', 'status']);
        });

        DB::statement('ALTER TABLE loans ADD CONSTRAINT loans_amount_check CHECK (original_amount > 0)');
        DB::statement("ALTER TABLE loans ADD CONSTRAINT loans_direction_check CHECK (direction IN ('lending','borrowing'))");
        DB::statement("ALTER TABLE loans ADD CONSTRAINT loans_status_check
            CHECK (status IN ('outstanding','partially_paid','fully_paid','overdue','cancelled'))");
        DB::statement('ALTER TABLE loans ADD CONSTRAINT loans_due_date_check
            CHECK (due_date IS NULL OR due_date >= loan_date)');

        // Kolom transactions.loan_id sudah ada sejak awal, FK-nya baru bisa dibuat sekarang
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreign('loan_id')->references('id')->on('loans')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['loan_id']);
        });

        Schema::dropIfExists('loans');
    }
};