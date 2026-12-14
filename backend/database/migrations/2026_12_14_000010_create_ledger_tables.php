<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('entry_no', 64);
            $table->date('entry_date');
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('description')->nullable();
            $table->decimal('total_debit', 18, 4)->default(0);
            $table->decimal('total_credit', 18, 4)->default(0);
            $table->enum('status', ['posted', 'reversed'])->default('posted');
            $table->unsignedBigInteger('reversal_of_id')->nullable();
            $table->unsignedBigInteger('fiscal_period_id')->nullable();
            $table->string('idempotency_key', 128)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'entry_no'], 'journal_entries_tenant_entry_no_uq');
            $table->unique(['tenant_id', 'idempotency_key'], 'journal_entries_tenant_idempotency_uq');
            $table->index(['tenant_id', 'entry_date'], 'journal_entries_tenant_date_idx');
            $table->index(['tenant_id', 'reference_type', 'reference_id'], 'journal_entries_tenant_reference_idx');
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->restrictOnDelete();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->decimal('debit', 18, 4)->default(0);
            $table->decimal('credit', 18, 4)->default(0);
            $table->string('narration')->nullable();
            $table->unsignedSmallInteger('line_no')->default(1);
            $table->timestamps();

            $table->index(['tenant_id', 'journal_entry_id'], 'journal_lines_tenant_entry_idx');
            $table->index(['tenant_id', 'account_id'], 'journal_lines_tenant_account_idx');
        });

        Schema::create('customer_ledger', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->date('transaction_date');
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('entry_no', 64)->nullable();
            $table->string('description')->nullable();
            $table->decimal('debit', 18, 4)->default(0);
            $table->decimal('credit', 18, 4)->default(0);
            $table->decimal('balance', 18, 4)->default(0);
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'customer_id', 'transaction_date'], 'customer_ledger_lookup_idx');
        });

        Schema::create('supplier_ledger', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->date('transaction_date');
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('entry_no', 64)->nullable();
            $table->string('description')->nullable();
            $table->decimal('debit', 18, 4)->default(0);
            $table->decimal('credit', 18, 4)->default(0);
            $table->decimal('balance', 18, 4)->default(0);
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'supplier_id', 'transaction_date'], 'supplier_ledger_lookup_idx');
        });

        Schema::create('courier_ledger', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->foreignId('courier_id')->constrained('couriers')->restrictOnDelete();
            $table->date('transaction_date');
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('entry_no', 64)->nullable();
            $table->string('description')->nullable();
            $table->decimal('debit', 18, 4)->default(0);
            $table->decimal('credit', 18, 4)->default(0);
            $table->decimal('balance', 18, 4)->default(0);
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'courier_id', 'transaction_date'], 'courier_ledger_lookup_idx');
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->enum('type', ['receipt', 'payment']);
            $table->string('party_type', 32);
            $table->unsignedBigInteger('party_id');
            $table->decimal('amount', 18, 4);
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->restrictOnDelete();
            $table->string('reference', 128)->nullable();
            $table->date('transaction_date');
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->enum('status', ['active', 'reversed'])->default('active');
            $table->timestamps();

            $table->index(['tenant_id', 'party_type', 'party_id'], 'payment_transactions_party_idx');
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->date('expense_date');
            $table->foreignId('category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->restrictOnDelete();
            $table->decimal('amount', 18, 4);
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->restrictOnDelete();
            $table->string('reference', 128)->nullable();
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->enum('status', ['active', 'cancelled'])->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'expense_date'], 'expenses_tenant_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('courier_ledger');
        Schema::dropIfExists('supplier_ledger');
        Schema::dropIfExists('customer_ledger');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
    }
};
