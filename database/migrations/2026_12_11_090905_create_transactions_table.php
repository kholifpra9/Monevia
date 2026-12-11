<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('transaction_type', 30);
            $table->bigInteger('amount');
            $table->foreignUuid('category_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->foreignUuid('from_account_id')->nullable()->constrained('accounts')->restrictOnDelete();
            $table->foreignUuid('to_account_id')->nullable()->constrained('accounts')->restrictOnDelete();
            // FK ke loans ditambahkan di migration Phase 3
            $table->uuid('loan_id')->nullable();
            $table->foreignUuid('financial_period_id')->nullable()->constrained('financial_periods')->restrictOnDelete();
            $table->string('counterparty_name')->nullable();
            $table->date('transaction_date');
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('posted_at')->nullable();
            // Untuk mekanisme reversal (PRD 5.5.E). FK ditambahkan setelah tabel dibuat.
            $table->uuid('reversal_of_id')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'transaction_date']);
            $table->index(['user_id', 'transaction_type']);
            $table->index('from_account_id');
            $table->index('to_account_id');
            $table->index('financial_period_id');
            // Satu transaksi hanya bisa direversal sekali
            $table->unique('reversal_of_id');
        });

        // Self-reference: dibuat setelah primary key pada transactions.id ada
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreign('reversal_of_id')
                ->references('id')
                ->on('transactions')
                ->restrictOnDelete();
        });

        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_amount_check CHECK (amount > 0)");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_type_check
            CHECK (transaction_type IN ('income','expense','transfer','adjustment','opening_balance',
            'loan_disbursement','loan_repayment','borrowing','borrowing_repayment'))");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_status_check
            CHECK (status IN ('draft','posted','reversed'))");
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT transactions_transfer_accounts_check
            CHECK (transaction_type <> 'transfer' OR from_account_id <> to_account_id)");
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};