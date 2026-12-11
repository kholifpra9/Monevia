<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('ledger_account_id')->constrained('ledger_accounts')->restrictOnDelete();
            $table->string('name');
            $table->string('account_type', 20);
            $table->string('provider_name')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->integer('display_order')->default(0);
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique('ledger_account_id');
            $table->index(['user_id', 'status', 'display_order']);
        });

        DB::statement("ALTER TABLE accounts ADD CONSTRAINT accounts_type_check
            CHECK (account_type IN ('bank','e_wallet','cash','other'))");
        DB::statement("ALTER TABLE accounts ADD CONSTRAINT accounts_status_check
            CHECK (status IN ('active','archived'))");

        // Maksimal satu akun primary per user
        DB::statement("CREATE UNIQUE INDEX accounts_one_primary_per_user
            ON accounts (user_id) WHERE is_primary = true");
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};