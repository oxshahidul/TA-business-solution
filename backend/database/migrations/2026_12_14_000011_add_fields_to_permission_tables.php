<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('slug', 100)->nullable()->after('name');
            $table->text('description')->nullable()->after('slug');
            $table->boolean('is_system')->default(false)->after('description');
            $table->index(['tenant_id', 'slug'], 'roles_tenant_slug_idx');
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->string('module', 100)->nullable()->after('name');
            $table->text('description')->nullable()->after('module');
            $table->index('module', 'permissions_module_idx');
        });
    }

    public function down(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->dropIndex('permissions_module_idx');
            $table->dropColumn(['module', 'description']);
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropIndex('roles_tenant_slug_idx');
            $table->dropColumn(['slug', 'description', 'is_system']);
        });
    }
};
