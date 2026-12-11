<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('transaction_id')->constrained('transactions')->restrictOnDelete();
            $table->foreignUuid('ledger_account_id')->constrained('ledger_accounts')->restrictOnDelete();
            $table->bigInteger('debit_amount')->default(0);
            $table->bigInteger('credit_amount')->default(0);
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('transaction_id');
            $table->index('ledger_account_id');
        });

        // Jumlah positif dan hanya satu sisi yang terisi
        DB::statement("ALTER TABLE journal_entries ADD CONSTRAINT journal_entries_one_side_check
            CHECK (
                (debit_amount > 0 AND credit_amount = 0)
                OR (credit_amount > 0 AND debit_amount = 0)
            )");

        // Pengaman terakhir di level database: total debit = total kredit per transaksi.
        // Dicek saat COMMIT (deferred), jadi beberapa baris boleh diinsert bertahap dalam satu DB::transaction.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION assert_journal_balanced() RETURNS trigger AS $$
            DECLARE
                tx_id uuid;
                diff bigint;
            BEGIN
                tx_id := COALESCE(NEW.transaction_id, OLD.transaction_id);
                SELECT COALESCE(SUM(debit_amount), 0) - COALESCE(SUM(credit_amount), 0)
                  INTO diff
                  FROM journal_entries
                 WHERE transaction_id = tx_id;

                IF diff <> 0 THEN
                    RAISE EXCEPTION 'Journal for transaction % is not balanced (diff %)', tx_id, diff;
                END IF;
                RETURN NULL;
            END;
            $$ LANGUAGE plpgsql;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE CONSTRAINT TRIGGER journal_entries_balanced
            AFTER INSERT OR UPDATE OR DELETE ON journal_entries
            DEFERRABLE INITIALLY DEFERRED
            FOR EACH ROW EXECUTE FUNCTION assert_journal_balanced();
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS journal_entries_balanced ON journal_entries');
        DB::unprepared('DROP FUNCTION IF EXISTS assert_journal_balanced()');
        Schema::dropIfExists('journal_entries');
    }
};