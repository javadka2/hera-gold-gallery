<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('gold_deal_id')
                ->nullable()
                ->after('invoice_id')
                ->constrained('gold_deals')
                ->restrictOnDelete();
            $table->index('gold_deal_id', 'payments_gold_deal_id_index');
            $table->uuid('idempotency_key')->nullable()->unique('payments_idempotency_key_unique');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique('payments_idempotency_key_unique');
            $table->dropIndex('payments_gold_deal_id_index');
            $table->dropConstrainedForeignId('gold_deal_id');
        });
    }
};
