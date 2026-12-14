<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_due_collections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('receipt_no', 64);
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->date('collection_date');
            $table->decimal('amount', 18, 4);
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->restrictOnDelete();
            $table->string('reference', 128)->nullable();
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'receipt_no'], 'customer_due_collections_tenant_receipt_uq');
            $table->index(['tenant_id', 'collection_date'], 'customer_due_collections_tenant_date_idx');
            $table->index(['tenant_id', 'customer_id'], 'customer_due_collections_tenant_customer_idx');
        });

        Schema::create('courier_shipments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->foreignId('sale_id')->constrained('sales')->restrictOnDelete();
            $table->foreignId('courier_id')->constrained('couriers')->restrictOnDelete();
            $table->string('consignment_no', 128)->nullable();
            $table->string('tracking_no', 128)->nullable();
            $table->decimal('courier_charge', 18, 4)->default(0);
            $table->decimal('cod_amount', 18, 4)->default(0);
            $table->text('remarks')->nullable();
            $table->enum('status', ['in_transit', 'delivered', 'settled', 'cancelled'])->default('in_transit');
            $table->timestamps();

            $table->index(['tenant_id', 'courier_id'], 'courier_shipments_tenant_courier_idx');
            $table->index(['tenant_id', 'tracking_no'], 'courier_shipments_tenant_tracking_idx');
        });

        Schema::create('courier_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->foreignId('courier_id')->constrained('couriers')->restrictOnDelete();
            $table->foreignId('shipment_id')->nullable()->constrained('courier_shipments')->restrictOnDelete();
            $table->enum('type', ['cod_receivable', 'settlement', 'charge', 'adjustment']);
            $table->decimal('amount', 18, 4);
            $table->string('reference', 128)->nullable();
            $table->date('transaction_date');
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'courier_id', 'transaction_date'], 'courier_transactions_tenant_courier_date_idx');
        });

        Schema::create('courier_collections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('receipt_no', 64);
            $table->foreignId('courier_id')->constrained('couriers')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('courier_categories')->restrictOnDelete();
            $table->date('collection_date');
            $table->decimal('amount', 18, 4);
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->restrictOnDelete();
            $table->string('reference', 128)->nullable();
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'receipt_no'], 'courier_collections_tenant_receipt_uq');
            $table->index(['tenant_id', 'courier_id'], 'courier_collections_tenant_courier_idx');
        });

        Schema::create('collection_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('collection_id');
            $table->enum('collection_type', ['customer', 'courier']);
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->decimal('amount', 18, 4);
            $table->timestamps();

            $table->index(['tenant_id', 'collection_id', 'collection_type'], 'collection_allocations_tenant_collection_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_allocations');
        Schema::dropIfExists('courier_collections');
        Schema::dropIfExists('courier_transactions');
        Schema::dropIfExists('courier_shipments');
        Schema::dropIfExists('customer_due_collections');
    }
};
