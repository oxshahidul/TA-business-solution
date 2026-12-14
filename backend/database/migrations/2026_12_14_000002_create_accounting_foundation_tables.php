<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('code', 32);
            $table->string('name');
            $table->enum('type', ['asset', 'liability', 'equity', 'revenue', 'expense', 'cogs']);
            $table->string('sub_type', 64)->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_control')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'code'], 'accounts_tenant_code_uq');
            $table->index(['tenant_id', 'type'], 'accounts_tenant_type_idx');
        });

        Schema::create('fiscal_periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('name', 100);
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('closed_by')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'start_date', 'end_date'], 'fiscal_periods_tenant_dates_uq');
            $table->index(['tenant_id', 'status'], 'fiscal_periods_tenant_status_idx');
        });

        Schema::create('accounting_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('valuation_method', 32)->default('weighted_average');
            $table->boolean('tax_enabled')->default(false);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->unsignedBigInteger('tax_account_id')->nullable();
            $table->unsignedBigInteger('ar_account_id')->nullable();
            $table->unsignedBigInteger('ap_account_id')->nullable();
            $table->unsignedBigInteger('cash_account_id')->nullable();
            $table->unsignedBigInteger('bank_account_id')->nullable();
            $table->unsignedBigInteger('inventory_account_id')->nullable();
            $table->unsignedBigInteger('cogs_account_id')->nullable();
            $table->unsignedBigInteger('sales_account_id')->nullable();
            $table->unsignedBigInteger('sales_return_account_id')->nullable();
            $table->unsignedBigInteger('courier_receivable_account_id')->nullable();
            $table->unsignedBigInteger('courier_charge_account_id')->nullable();
            $table->unsignedBigInteger('expense_account_id')->nullable();
            $table->unsignedBigInteger('opening_equity_account_id')->nullable();
            $table->unsignedBigInteger('adjustment_account_id')->nullable();
            $table->tinyInteger('decimal_precision')->default(4);
            $table->tinyInteger('fiscal_year_start_month')->default(7);
            $table->timestamps();

            $table->unique(['tenant_id'], 'accounting_settings_tenant_uq');
        });

        Schema::create('number_sequences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('key', 64);
            $table->string('prefix', 32)->nullable();
            $table->string('suffix', 32)->nullable();
            $table->unsignedSmallInteger('padding')->default(4);
            $table->unsignedBigInteger('next_value')->default(1);
            $table->enum('reset_frequency', ['never', 'yearly', 'monthly'])->default('never');
            $table->timestamps();

            $table->unique(['tenant_id', 'key'], 'number_sequences_tenant_key_uq');
        });

        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('key', 128);
            $table->string('route', 200)->nullable();
            $table->unsignedSmallInteger('response_code')->default(200);
            $table->json('response_body')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['tenant_id', 'key'], 'idempotency_keys_tenant_key_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('number_sequences');
        Schema::dropIfExists('accounting_settings');
        Schema::dropIfExists('fiscal_periods');
        Schema::dropIfExists('accounts');
    }
};
