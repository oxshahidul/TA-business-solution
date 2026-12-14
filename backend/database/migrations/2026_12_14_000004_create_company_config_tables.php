<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('legal_name');
            $table->string('trading_name')->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('tax_id')->nullable();
            $table->string('currency', 8)->default('BDT');
            $table->tinyInteger('fiscal_year_start_month')->default(7);
            $table->timestamps();
            $table->unique(['tenant_id'], 'company_profiles_tenant_uq');
        });

        Schema::create('invoice_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('logo_path')->nullable();
            $table->string('company_name')->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('tax_id')->nullable();
            $table->text('footer_note')->nullable();
            $table->text('terms')->nullable();
            $table->boolean('show_tax')->default(false);
            $table->timestamps();
            $table->unique(['tenant_id'], 'invoice_settings_tenant_uq');
        });

        Schema::create('tax_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->boolean('enabled')->default(false);
            $table->string('name', 64)->default('VAT');
            $table->decimal('rate', 5, 2)->default(0);
            $table->string('registration_no')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id'], 'tax_settings_tenant_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_settings');
        Schema::dropIfExists('invoice_settings');
        Schema::dropIfExists('company_profiles');
    }
};
