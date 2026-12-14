<?php

use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\AdminRoleController;
use App\Http\Controllers\Api\V1\AdminSettingController;
use App\Http\Controllers\Api\V1\AdminUserController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DueCollectionController;
use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\LookupController;
use App\Http\Controllers\Api\V1\PurchasesController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SalesController;
use App\Http\Controllers\Api\V1\SalesReturnController;
use App\Http\Controllers\Api\V1\WarehouseTransferController;
use App\Http\Controllers\Api\V1\PlatformTenantController;
use App\Http\Controllers\Api\V1\TenantController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 — Multi-tenant SaaS Inventory Management System
|--------------------------------------------------------------------------
| All business endpoints are added in later phases under the tenanted group.
| Tenant context is always derived from the authenticated token server-side.
*/

Route::prefix('v1')->middleware(\App\Http\Middleware\ForceJson::class)->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'resolve.tenant'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);

        // Single-company business APIs.
        Route::middleware(['tenanted'])->group(function () {
            Route::get('/tenant/current', [TenantController::class, 'current']);

            Route::middleware('can:dashboard.view')->group(function () {
                Route::get('/dashboard', [DashboardController::class, 'index']);
            });

            Route::get('/lookups/warehouses', [LookupController::class, 'warehouses']);

            // Phase 4 — Inventory engine
            Route::middleware('can:stock.adjust')->group(function () {
                Route::post('/inventory/opening-stock', [InventoryController::class, 'openingStock']);
            });
            Route::middleware('can:stock.view')->group(function () {
                Route::get('/inventory/stock-balances', [InventoryController::class, 'balances']);
                Route::get('/inventory/stock-movements', [InventoryController::class, 'movements']);
                Route::get('/inventory/valuation', [InventoryController::class, 'valuation']);
                Route::get('/inventory/reconcile', [InventoryController::class, 'reconcile']);
            });

            // Phase 4 — Warehouse transfers
            Route::middleware('can:transfers.view')->group(function () {
                Route::get('/warehouse-transfers/grn', [WarehouseTransferController::class, 'grn']);
                Route::get('/warehouse-transfers', [WarehouseTransferController::class, 'index']);
                Route::get('/warehouse-transfers/{id}', [WarehouseTransferController::class, 'show'])->whereNumber('id');
            });
            Route::middleware('can:transfers.create')->post('/warehouse-transfers', [WarehouseTransferController::class, 'store']);

            // Phase 5 — Sales
            Route::middleware('can:sales.view')->group(function () {
                Route::get('/sales', [SalesController::class, 'index']);
                Route::get('/sales/{id}/invoice', [SalesController::class, 'invoice'])->whereNumber('id');
                Route::get('/sales/{id}/invoice/pdf', [SalesController::class, 'invoicePdf'])->whereNumber('id');
                Route::get('/sales/{id}', [SalesController::class, 'show'])->whereNumber('id');
            });
            Route::middleware(['can:sales.create', 'idempotent'])->post('/sales', [SalesController::class, 'store']);
            Route::middleware('can:sales.edit')->put('/sales/{id}', [SalesController::class, 'update'])->whereNumber('id');
            Route::middleware(['can:sales.collect_due', 'idempotent'])->post('/sales/{id}/collect-due', [SalesController::class, 'collectDue'])->whereNumber('id');
            Route::middleware('can:sales.edit')->post('/sales/{id}/fully-paid', [SalesController::class, 'markFullyPaid'])->whereNumber('id');
            Route::middleware('can:sales.reverse')->post('/sales/{id}/reverse', [SalesController::class, 'reverse'])->whereNumber('id');

            // Phase 5 — Purchase
            Route::middleware('can:purchases.view')->group(function () {
                Route::get('/purchases/grn', [PurchasesController::class, 'grn']);
                Route::get('/purchases', [PurchasesController::class, 'index']);
                Route::get('/purchases/{id}', [PurchasesController::class, 'show'])->whereNumber('id');
            });
            Route::middleware(['can:purchases.create', 'idempotent'])->post('/purchases', [PurchasesController::class, 'store']);
            Route::middleware(['can:purchases.edit', 'idempotent'])->post('/purchases/{id}/pay', [PurchasesController::class, 'pay'])->whereNumber('id');
            Route::middleware('can:purchases.cancel')->post('/purchases/{id}/reverse', [PurchasesController::class, 'reverse'])->whereNumber('id');

            // Phase 6 — Due Collections
            Route::middleware('can:due_collections.view')->group(function () {
                Route::get('/due-collections/customer', [DueCollectionController::class, 'customerIndex']);
                Route::get('/due-collections/customer/{id}', [DueCollectionController::class, 'customerShow'])->whereNumber('id');
            });
            Route::middleware(['can:due_collections.create', 'idempotent'])->post('/due-collections/customer', [DueCollectionController::class, 'customerStore']);

            Route::middleware('can:courier_collections.view')->group(function () {
                Route::get('/due-collections/courier', [DueCollectionController::class, 'courierIndex']);
                Route::get('/due-collections/courier/{id}', [DueCollectionController::class, 'courierShow'])->whereNumber('id');
            });
            Route::middleware(['can:courier_collections.create', 'idempotent'])->post('/due-collections/courier', [DueCollectionController::class, 'courierStore']);

            // Phase 6 — Sales Returns
            Route::middleware('can:returns.view')->group(function () {
                Route::get('/sales-returns', [SalesReturnController::class, 'index']);
                Route::get('/sales-returns/{id}', [SalesReturnController::class, 'show'])->whereNumber('id');
            });
            Route::middleware(['can:returns.create', 'idempotent'])->post('/sales-returns', [SalesReturnController::class, 'store']);
            Route::middleware('can:returns.reverse')->post('/sales-returns/{id}/reverse', [SalesReturnController::class, 'reverse'])->whereNumber('id');

            // Phase 7 — Reporting
            Route::get('/reports/{type}', [ReportController::class, 'show']);

            // Admin Setup — master data
            Route::middleware('resource.can')->group(function () {
                Route::get('/admin/{resource}', [AdminController::class, 'index']);
                Route::get('/admin/{resource}/{id}', [AdminController::class, 'show']);
                Route::post('/admin/{resource}', [AdminController::class, 'store']);
                Route::put('/admin/{resource}/{id}', [AdminController::class, 'update']);
                Route::delete('/admin/{resource}/{id}', [AdminController::class, 'destroy']);
            });

            Route::prefix('admin')->group(function () {
                Route::get('/users', [AdminUserController::class, 'index'])->middleware('can:users.view');
                Route::post('/users', [AdminUserController::class, 'store'])->middleware('can:users.create');
                Route::put('/users/{id}', [AdminUserController::class, 'update'])->middleware('can:users.edit');
                Route::delete('/users/{id}', [AdminUserController::class, 'destroy'])->middleware('can:users.delete');

                Route::get('/roles', [AdminRoleController::class, 'index'])->middleware('can:roles.view');
                Route::get('/permissions', [AdminRoleController::class, 'permissions'])->middleware('can:roles.view');
                Route::post('/roles', [AdminRoleController::class, 'store'])->middleware('can:roles.manage');
                Route::put('/roles/{id}', [AdminRoleController::class, 'update'])->middleware('can:roles.manage');

                Route::get('/settings/{key}', [AdminSettingController::class, 'show']);
                Route::put('/settings/{key}', [AdminSettingController::class, 'update']);
            });

            Route::get('/ping', fn () => response()->json([
                'success' => true,
                'data' => ['tenant_id' => app(\App\Support\TenantContext::class)->id()],
            ]));

            // Phase 3+: admin, products, customers, ...
            // Phase 4+: stock, transfers, ...
            // Phase 5+: sales, purchases, ...
            // Phase 6+: collections, returns, ...
            // Phase 7+: reports, ...
        });
    });
});
