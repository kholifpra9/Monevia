<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignUuid('replaces_transaction_id')
                ->nullable()
                ->constrained('transactions')
                ->restrictOnDelete();

            // Satu transaksi hanya bisa digantikan sekali
            $table->unique('replaces_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique(['replaces_transaction_id']);
            $table->dropForeign(['replaces_transaction_id']);
            $table->dropColumn('replaces_transaction_id');
        });
    }
};