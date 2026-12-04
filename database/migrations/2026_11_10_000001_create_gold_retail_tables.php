<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gold_tax_policies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->restrictOnDelete();
            $t->date('effective_from');
            $t->decimal('vat_percent', 5, 2);
            $t->string('source_reference', 500);
            $t->foreignId('approved_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->unique(['company_id', 'effective_from']);
        });
        Schema::create('gold_rate_snapshots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->restrictOnDelete();
            $t->decimal('rate_per_gram_750_rial', 20, 0);
            $t->decimal('base_fineness', 6, 2)->default(750);
            $t->string('source_reference', 500);
            $t->foreignId('entered_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->index(['company_id', 'created_at']);
        });
        Schema::create('gold_account_settings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->restrictOnDelete();
            $t->foreignId('fiscal_year_id')->constrained()->restrictOnDelete();
            $t->foreignId('sales_subject_id')->constrained('subjects')->restrictOnDelete();
            $t->foreignId('inventory_subject_id')->constrained('subjects')->restrictOnDelete();
            $t->foreignId('cogs_subject_id')->constrained('subjects')->restrictOnDelete();
            $t->foreignId('vat_subject_id')->constrained('subjects')->restrictOnDelete();
            $t->timestamps();
            $t->unique('fiscal_year_id');
        });
        Schema::create('gold_pieces', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->restrictOnDelete();
            $t->string('sku', 80);
            $t->string('name', 150);
            $t->string('location', 120)->default('ویترین');
            $t->decimal('gross_weight_g', 20, 6);
            $t->decimal('stone_weight_g', 20, 6)->default(0);
            $t->decimal('net_gold_weight_g', 20, 6);
            $t->decimal('fineness_per_mille', 6, 2);
            $t->decimal('equivalent_750_weight_g', 20, 6);
            $t->decimal('acquisition_cost_rial', 20, 0);
            $t->foreignId('supplier_customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $t->foreignId('acquisition_document_id')->nullable()->constrained('documents')->restrictOnDelete();
            $t->string('origin', 24)->default('supplier_purchase');
            $t->string('status', 24)->default('available');
            $t->timestamp('reserved_until')->nullable();
            $t->foreignId('reserved_for_customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $t->foreignId('reserved_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->unique(['company_id', 'sku']);
            $t->index(['company_id', 'status']);
        });
        Schema::create('gold_deals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->restrictOnDelete();
            $t->foreignId('fiscal_year_id')->constrained()->restrictOnDelete();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->foreignId('rate_snapshot_id')->constrained('gold_rate_snapshots')->restrictOnDelete();
            $t->foreignId('tax_policy_id')->constrained('gold_tax_policies')->restrictOnDelete();
            $t->string('type', 24)->default('sale');
            $t->string('status', 24)->default('draft');
            $t->uuid('idempotency_key');
            $t->json('pricing_snapshot');
            $t->decimal('total_rial', 20, 0);
            $t->foreignId('document_id')->nullable()->constrained('documents')->restrictOnDelete();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamp('posted_at')->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'idempotency_key']);
            $t->index(['company_id', 'status']);
        });
        Schema::create('gold_deal_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('gold_deal_id')->constrained('gold_deals')->restrictOnDelete();
            $t->foreignId('gold_piece_id')->constrained('gold_pieces')->restrictOnDelete();
            $t->json('piece_snapshot');
            $t->json('pricing_snapshot');
            $t->timestamps();
            $t->unique('gold_piece_id'); // First version: one irreversible sale per physical piece.
        });
        Schema::create('gold_inventory_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->restrictOnDelete();
            $t->foreignId('gold_piece_id')->constrained('gold_pieces')->restrictOnDelete();
            $t->foreignId('gold_deal_id')->nullable()->constrained('gold_deals')->restrictOnDelete();
            $t->string('type', 25);
            $t->string('from_location', 120)->nullable();
            $t->string('to_location', 120)->nullable();
            $t->decimal('net_weight_g', 20, 6);
            $t->decimal('equivalent_750_weight_g', 20, 6);
            $t->foreignId('performed_by')->constrained('users')->restrictOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['company_id', 'created_at']);
        });
        Schema::create('gold_weight_ledger_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->restrictOnDelete();
            $t->foreignId('fiscal_year_id')->constrained()->restrictOnDelete();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->foreignId('gold_deal_id')->nullable()->constrained('gold_deals')->restrictOnDelete();
            $t->string('direction', 10); // debit or credit, never a rial conversion
            $t->decimal('weight_g', 20, 6);
            $t->decimal('equivalent_750_weight_g', 20, 6);
            $t->string('reason', 150);
            $t->foreignId('performed_by')->constrained('users')->restrictOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['company_id', 'customer_id']);
        });
        Schema::create('gold_moadian_submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('gold_deal_id')->constrained('gold_deals')->restrictOnDelete();
            $t->string('status', 32)->default('not_submitted');
            $t->string('payload_version', 64)->nullable();
            $t->string('payload_hash', 64)->nullable();
            $t->string('reference_number', 120)->nullable();
            $t->json('response_snapshot')->nullable();
            $t->timestamp('attempted_at')->nullable();
            $t->timestamps();
            $t->unique('gold_deal_id');
        });
        Schema::create('gold_crm_followups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->restrictOnDelete();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->foreignId('assigned_to')->constrained('users')->restrictOnDelete();
            $t->string('title', 150);
            $t->text('note')->nullable();
            $t->date('due_date');
            $t->string('status', 15)->default('open');
            $t->timestamps();
            $t->index(['company_id', 'due_date', 'status']);
        });
    }

    public function down(): void
    {
        foreach (['gold_crm_followups','gold_moadian_submissions','gold_weight_ledger_entries',
            'gold_inventory_movements','gold_deal_lines','gold_deals','gold_pieces',
            'gold_account_settings','gold_rate_snapshots','gold_tax_policies'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
