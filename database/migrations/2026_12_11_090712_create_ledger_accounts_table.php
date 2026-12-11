<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ledger_accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('account_class', 20);
            $table->string('normal_balance', 10);
            // Referensi longgar ke entitas terkait (accounts, categories, loans). Tanpa FK karena polimorfik.
            $table->string('related_entity_type')->nullable();
            $table->uuid('related_entity_id')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'account_class']);
            $table->index(['related_entity_type', 'related_entity_id']);
        });

        DB::statement("ALTER TABLE ledger_accounts ADD CONSTRAINT ledger_accounts_class_check
            CHECK (account_class IN ('asset','liability','equity','income','expense'))");
        DB::statement("ALTER TABLE ledger_accounts ADD CONSTRAINT ledger_accounts_normal_balance_check
            CHECK (normal_balance IN ('debit','credit'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_accounts');
    }
};