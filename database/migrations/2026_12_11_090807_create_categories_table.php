<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('ledger_account_id')->constrained('ledger_accounts')->restrictOnDelete();
            $table->string('name');
            $table->string('category_type', 10);
            $table->string('icon')->nullable();
            $table->integer('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique('ledger_account_id');
            $table->unique(['user_id', 'category_type', 'name']);
        });

        DB::statement("ALTER TABLE categories ADD CONSTRAINT categories_type_check
            CHECK (category_type IN ('income','expense'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};