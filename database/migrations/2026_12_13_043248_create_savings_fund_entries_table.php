<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('savings_fund_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('fund_id')->constrained('savings_funds')->restrictOnDelete();
            $table->foreignUuid('account_id')->constrained('accounts')->restrictOnDelete();
            $table->string('entry_type', 20);
            $table->bigInteger('amount');
            $table->foreignUuid('linked_transaction_id')->nullable()->constrained('transactions')->restrictOnDelete();
            $table->date('transaction_date');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('fund_id');
            $table->index('account_id');
            $table->index('linked_transaction_id');
            $table->index(['user_id', 'transaction_date']);
        });

        DB::statement('ALTER TABLE savings_fund_entries ADD CONSTRAINT savings_fund_entries_amount_check CHECK (amount > 0)');
        DB::statement("ALTER TABLE savings_fund_entries ADD CONSTRAINT savings_fund_entries_type_check
            CHECK (entry_type IN ('allocation','release'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_fund_entries');
    }
};