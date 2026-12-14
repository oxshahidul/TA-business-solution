# DATABASE DOCUMENTATION

> Multi-Tenant SaaS Inventory Management System
> Status: **Phase 1 final** — implemented as migrations on MariaDB 10.11 (MySQL-compatible), verified 2026-12-14.

---

## 1. Conventions

- Engine: **InnoDB** everywhere. Charset `utf8mb4`, collation `utf8mb4_unicode_ci`.
- Every business table has: `id` (BIGINT UNSIGNED), `tenant_id` (BIGINT UNSIGNED), `created_at`, `updated_at`, and `deleted_at` (soft deletes) where applicable.
- Money: `DECIMAL(18,4)`. Quantities: `DECIMAL(18,4)`. Percentages: `DECIMAL(5,2)`.
- All FK columns are indexed; composite indexes always lead with `tenant_id`.
- Unique keys are **tenant-scoped** (e.g. `UNIQUE(tenant_id, code)`).
- `tenant_id` is set server-side from `TenantContext`, never accepted from the client.
- Dates stored as `DATE`/`DATETIME` in UTC; display converted per tenant timezone.

---

## 2. Entity Relationship Diagram (Initial)

### 2.1 SaaS Core + Master Data

```mermaid
erDiagram
    PLANS ||--o{ TENANTS : "subscribed via"
    TENANTS ||--o{ SUBSCRIPTIONS : has
    PLANS ||--o{ SUBSCRIPTIONS : for
    TENANTS ||--o{ TENANT_USERS : has
    USERS ||--o{ TENANT_USERS : belongs
    USERS ||--o{ USER_ROLES : assigned
    ROLES ||--o{ USER_ROLES : via
    ROLES ||--o{ ROLE_PERMISSIONS : has
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : in
    TENANTS ||--o{ AUDIT_LOGS : logs
    USERS ||--o{ AUDIT_LOGS : acts

    TENANTS ||--o{ CATEGORIES : owns
    CATEGORIES ||--o{ SUB_CATEGORIES : has
    TENANTS ||--o{ UNITS : owns
    TENANTS ||--o{ WAREHOUSES : owns
    TENANTS ||--o{ PRODUCTS : owns
    CATEGORIES ||--o{ PRODUCTS : classifies
    SUB_CATEGORIES ||--o{ PRODUCTS : classifies
    UNITS ||--o{ PRODUCTS : measures
    TENANTS ||--o{ CUSTOMERS : owns
    TENANTS ||--o{ SUPPLIERS : owns
    TENANTS ||--o{ COURIERS : owns
    TENANTS ||--o{ PAYMENT_METHODS : owns
    TENANTS ||--o{ EXPENSE_CATEGORIES : owns
    TENANTS ||--o{ COURIER_CATEGORIES : owns
```

### 2.2 Sales + Returns

```mermaid
erDiagram
    CUSTOMERS ||--o{ SALES : buys
    WAREHOUSES ||--o{ SALES : fulfills
    SALES ||--o{ SALE_ITEMS : contains
    PRODUCTS ||--o{ SALE_ITEMS : sold
    UNITS ||--o{ SALE_ITEMS : measured
    SALES ||--o{ SALE_PAYMENTS : paid_by
    PAYMENT_METHODS ||--o{ SALE_PAYMENTS : via
    SALES ||--o{ COURIER_SHIPMENTS : shipped
    COURIERS ||--o{ COURIER_SHIPMENTS : carries
    SALES ||--o{ SALES_RETURNS : returned
    CUSTOMERS ||--o{ SALES_RETURNS : requests
    WAREHOUSES ||--o{ SALES_RETURNS : receives
    SALES_RETURNS ||--o{ SALES_RETURN_ITEMS : contains
    SALE_ITEMS ||--o{ SALES_RETURN_ITEMS : against
```

### 2.3 Purchase + Warehouse + Courier

```mermaid
erDiagram
    SUPPLIERS ||--o{ PURCHASES : supplies
    WAREHOUSES ||--o{ PURCHASES : receives
    PURCHASES ||--o{ PURCHASE_ITEMS : contains
    PRODUCTS ||--o{ PURCHASE_ITEMS : bought
    PURCHASES ||--o{ PURCHASE_PAYMENTS : paid_by
    PAYMENT_METHODS ||--o{ PURCHASE_PAYMENTS : via

    WAREHOUSES ||--o{ WAREHOUSE_TRANSFERS : source
    WAREHOUSES ||--o{ WAREHOUSE_TRANSFERS : destination
    WAREHOUSE_TRANSFERS ||--o{ WAREHOUSE_TRANSFER_ITEMS : contains
    PRODUCTS ||--o{ WAREHOUSE_TRANSFER_ITEMS : moved

    PRODUCTS ||--o{ STOCK_BALANCES : per_warehouse
    WAREHOUSES ||--o{ STOCK_BALANCES : holds
    PRODUCTS ||--o{ STOCK_MOVEMENTS : ledger
    WAREHOUSES ||--o{ STOCK_MOVEMENTS : ledger
    PRODUCTS ||--o{ STOCK_ADJUSTMENTS : adjusted
    WAREHOUSES ||--o{ STOCK_ADJUSTMENTS : adjusted

    COURIERS ||--o{ COURIER_TRANSACTIONS : has
    COURIERS ||--o{ COURIER_COLLECTIONS : settled
    COURIER_CATEGORIES ||--o{ COURIER_COLLECTIONS : categorized
    WAREHOUSES ||--o{ COURIER_COLLECTIONS : at
    CUSTOMERS ||--o{ CUSTOMER_DUE_COLLECTIONS : pays
    WAREHOUSES ||--o{ CUSTOMER_DUE_COLLECTIONS : at
    PAYMENT_METHODS ||--o{ CUSTOMER_DUE_COLLECTIONS : via
```

### 2.4 Accounting

```mermaid
erDiagram
    ACCOUNTS ||--o{ ACCOUNTS : parent
    TENANTS ||--o{ ACCOUNTS : owns
    TENANTS ||--o{ JOURNAL_ENTRIES : posts
    FISCAL_PERIODS ||--o{ JOURNAL_ENTRIES : contains
    JOURNAL_ENTRIES ||--o{ JOURNAL_LINES : has
    ACCOUNTS ||--o{ JOURNAL_LINES : debited_credited
    JOURNAL_ENTRIES ||--o{ JOURNAL_ENTRIES : reverses
    JOURNAL_ENTRIES ||--o{ CUSTOMER_LEDGER : refs
    CUSTOMERS ||--o{ CUSTOMER_LEDGER : has
    JOURNAL_ENTRIES ||--o{ SUPPLIER_LEDGER : refs
    SUPPLIERS ||--o{ SUPPLIER_LEDGER : has
    JOURNAL_ENTRIES ||--o{ COURIER_LEDGER : refs
    COURIERS ||--o{ COURIER_LEDGER : has
    PAYMENT_TRANSACTIONS ||--o{ JOURNAL_ENTRIES : posts
    EXPENSE_CATEGORIES ||--o{ EXPENSES : categorized
    EXPENSES ||--o{ JOURNAL_ENTRIES : posts
    TENANTS ||--o{ ACCOUNTING_SETTINGS : config
```

---

## 3. Table Catalog (Initial)

Legend: `PK` primary key, `FK` foreign key, `UQ` unique, `IDX` index. All tables implicitly have `tenant_id` unless noted.

### 3.1 SaaS Core

| Table | Key columns |
|-------|-------------|
| `tenants` | id PK, name, slug UQ, domain UQ, status, plan_id FK, currency, timezone, settings JSON, timers |
| `plans` | id PK, name, slug UQ, price, billing_cycle, limits JSON, is_active |
| `subscriptions` | id PK, tenant_id, plan_id FK, starts_at, ends_at, status, trial_ends_at |
| `users` | id PK, name, email UQ, phone, password, is_super_admin, status, avatar, last_login_at |
| `tenant_users` | id PK, tenant_id, user_id FK, status, UQ(tenant_id,user_id) |
| `roles` | id PK, tenant_id (NULL = global), name, slug, description, is_system, UQ(tenant_id,slug) |
| `permissions` | id PK, name, slug UQ, module, description |
| `role_permissions` | role_id FK, permission_id FK, PK(role_id,permission_id) |
| `user_roles` | user_id FK, role_id FK, tenant_id, PK(tenant_id,user_id,role_id) |
| `audit_logs` | id PK, tenant_id, user_id, action, module, entity_type, entity_id, old_values JSON, new_values JSON, ip, user_agent |

### 3.2 Master Data

| Table | Key columns |
|-------|-------------|
| `categories` | id, name, code, description, is_active, UQ(tenant_id,code) |
| `sub_categories` | id, category_id FK, name, code, description, is_active, UQ(tenant_id,code) |
| `units` | id, name, code, base_unit_id FK(nullable), conversion_factor, is_active, UQ(tenant_id,code) |
| `warehouses` | id, name, code, address, phone, is_default, is_active, UQ(tenant_id,code) |
| `products` | id, name, code (auto), category_id FK, sub_category_id FK(nullable), unit_id FK, image_path, reorder_level, remarks, is_active, UQ(tenant_id,code) |
| `customers` | id, name, code (auto), mobile, email, address, opening_balance, current_balance, credit_limit, is_active, UQ(tenant_id,code) |
| `suppliers` | id, name, code, mobile, email, address, opening_balance, current_balance, is_active, UQ(tenant_id,code) |
| `couriers` | id, name, code, mobile, email, address, opening_balance, current_balance, is_active, UQ(tenant_id,code) |
| `payment_methods` | id, name, code, type(cash/bank/mobile/other), account_reference, is_active, UQ(tenant_id,code) |
| `expense_categories` | id, name, code, description, is_active, UQ(tenant_id,code) |
| `courier_categories` | id, name, code, description, is_active, UQ(tenant_id,code) |

### 3.3 Sales

| Table | Key columns |
|-------|-------------|
| `sales` | id, invoice_no (auto, UQ tenant+no), sale_date, warehouse_id FK, customer_id FK, remarks, subtotal, discount_amount, tax_amount, total_amount, received_amount, due_amount, payment_status, courier_enabled, courier_id FK(nullable), courier_charge, cod_amount, courier_remarks, status(active/cancelled), journal_entry_id FK(nullable), created_by, updated_by |
| `sale_items` | id, sale_id FK, product_id FK, product_name (snapshot), unit_id FK, quantity, unit_price, discount_amount, tax_rate, tax_amount, line_total, unit_cost (historical), cogs_amount, returned_quantity |
| `sale_payments` | id, sale_id FK, payment_date, amount, payment_method_id FK, reference, journal_entry_id FK(nullable) |
| `sales_returns` | id, return_no (auto), return_date, sale_id FK, customer_id FK, warehouse_id FK, reason, total_quantity, total_amount, status, journal_entry_id FK(nullable), created_by |
| `sales_return_items` | id, sales_return_id FK, sale_item_id FK, product_id FK, quantity, unit_cost, amount |

### 3.4 Purchase

| Table | Key columns |
|-------|-------------|
| `purchases` | id, purchase_ref (auto), challan_no, purchase_date, warehouse_id FK, supplier_id FK(nullable), remarks, subtotal, tax_amount, total_amount, paid_amount, due_amount, payment_status, status, journal_entry_id FK(nullable) |
| `purchase_items` | id, purchase_id FK, product_id FK, unit_id FK, quantity, unit_price, tax_rate, tax_amount, line_total |
| `purchase_payments` | id, purchase_id FK, payment_date, amount, payment_method_id FK, reference, journal_entry_id FK(nullable) |

### 3.5 Warehouse / Stock

| Table | Key columns |
|-------|-------------|
| `warehouse_transfers` | id, reference_no (auto), transfer_date, source_warehouse_id FK, destination_warehouse_id FK, remarks, total_products, total_quantity, status, created_by |
| `warehouse_transfer_items` | id, transfer_id FK, product_id FK, unit_id FK, quantity, unit_cost |
| `stock_balances` | id, warehouse_id FK, product_id FK, quantity, average_cost, total_value, UQ(tenant_id,warehouse_id,product_id) |
| `stock_movements` | id, warehouse_id FK, product_id FK, movement_type, reference_type, reference_id, quantity (signed), unit_cost, balance_after, movement_date, created_by, IDX(tenant_id,product_id,warehouse_id,movement_date) |
| `stock_adjustments` | id, warehouse_id FK, product_id FK, adjustment_type, quantity, unit_cost, reason, reference_no, status, journal_entry_id FK(nullable) |

### 3.6 Courier & Collections

| Table | Key columns |
|-------|-------------|
| `courier_shipments` | id, sale_id FK, courier_id FK, consignment_no, tracking_no, courier_charge, cod_amount, remarks, status, IDX(tenant_id,tracking_no) |
| `courier_transactions` | id, courier_id FK, shipment_id FK(nullable), type(cod_receivable/settlement/charge/adjustment), amount, reference, transaction_date, journal_entry_id FK(nullable) |
| `courier_collections` | id, courier_id FK, warehouse_id FK, category_id FK, collection_date, amount, payment_method_id FK, reference, remarks, receipt_no, journal_entry_id FK(nullable) |
| `customer_due_collections` | id, warehouse_id FK, customer_id FK, collection_date, amount, payment_method_id FK, reference, receipt_no, remarks, journal_entry_id FK(nullable) |
| `collection_allocations` | id, collection_id FK, collection_type(customer/courier), reference_type, reference_id, amount — optional invoice-level allocation |

### 3.7 Accounting

| Table | Key columns |
|-------|-------------|
| `accounts` | id, code, name, type(asset/liability/equity/revenue/expense/cogs), sub_type, parent_id FK(nullable), is_system, is_control, is_active, UQ(tenant_id,code) |
| `journal_entries` | id, entry_no (auto), entry_date, reference_type, reference_id, description, total_debit, total_credit, status(posted/reversed), reversal_of_id FK(nullable), fiscal_period_id FK(nullable), created_by, posted_at, idempotency_key UQ |
| `journal_lines` | id, journal_entry_id FK, account_id FK, debit, credit, narration, line_no |
| `fiscal_periods` | id, name, start_date, end_date, status(open/closed), closed_at, closed_by, UQ(tenant_id,start_date,end_date) |
| `accounting_settings` | id, valuation_method, tax_enabled, tax_rate, tax_account_id FK, ar_account_id FK, ap_account_id FK, cash_account_id FK, bank_account_id FK, inventory_account_id FK, cogs_account_id FK, sales_account_id FK, sales_return_account_id FK, courier_receivable_account_id FK, courier_charge_account_id FK, expense_account_id FK, decimal_precision, fiscal_year_start_month |
| `customer_ledger` | id, customer_id FK, transaction_date, reference_type, reference_id, entry_no, description, debit, credit, balance, journal_entry_id FK(nullable), IDX(tenant_id,customer_id,transaction_date) |
| `supplier_ledger` | id, supplier_id FK, ... same shape ... |
| `courier_ledger` | id, courier_id FK, ... same shape ... |
| `payment_transactions` | id, type(receipt/payment), party_type(customer/supplier/courier), party_id, amount, payment_method_id FK, reference, transaction_date, journal_entry_id FK(nullable), status |
| `expenses` | id, expense_date, category_id FK, warehouse_id FK(nullable), amount, payment_method_id FK, reference, remarks, journal_entry_id FK(nullable), status |

### 3.8 Configuration

| Table | Key columns |
|-------|-------------|
| `number_sequences` | id, key(sale_invoice/purchase_ref/transfer_ref/return_ref/customer_receipt/courier_receipt/journal_entry), prefix, suffix, padding, next_value, reset_frequency, UQ(tenant_id,key) |
| `invoice_settings` | id, logo_path, company_name, address, phone, email, tax_id, footer_note, show_tax, terms |
| `company_profiles` | id, legal_name, trading_name, address, phone, email, website, logo_path, tax_id, currency, fiscal_year_start_month |
| `tax_settings` | id, enabled, name, rate, registration_no |
| `idempotency_keys` | id, key, user_id, route, response_code, response_body JSON, created_at, UQ(tenant_id,key) |

---

## 4. Relationships Summary

- One `tenant` has many of every master/transaction table.
- A `sale` has many `sale_items`, `sale_payments`, `sales_returns`, `courier_shipments`.
- A `sales_return` links back through `sale_items` to enforce "not more than sold minus previous returns".
- A `purchase` has many `purchase_items` and `purchase_payments`.
- A `warehouse_transfer` has many `warehouse_transfer_items`; each movement appears twice in `stock_movements` (source out, dest in).
- Every posted financial event links to exactly one `journal_entry`; a reversal links back via `reversal_of_id`.
- Party balances (`customers.current_balance`, etc.) are **derived caches** from ledgers, reconciled in tests.

---

## 5. Indexing & Constraints

- Leading column `tenant_id` on all composite indexes.
- `stock_balances`: UQ(tenant_id, warehouse_id, product_id) — critical for locking.
- `stock_movements`: IDX(tenant_id, product_id, warehouse_id, movement_date); IDX(tenant_id, reference_type, reference_id).
- `journal_entries`: UQ(tenant_id, entry_no); IDX(tenant_id, entry_date); UQ(tenant_id, idempotency_key).
- `journal_lines`: IDX(journal_entry_id); IDX(account_id, journal_entry_id).
- Ledger tables: IDX(tenant_id, party_id, transaction_date).
- All FKs `ON DELETE RESTRICT` (records are deactivated, not deleted).
- Check-like enforcement (application + migration where supported): `total_debit == total_credit` before `status = posted`.

---

## 6. Stock Movement Mapping

| Event | `stock_movements` rows | `stock_balances` effect | Journal |
|-------|------------------------|--------------------------|---------|
| Opening stock | 1 × `opening` (+qty at opening cost) | qty += , avg = opening cost | Dr Inventory / Cr Opening Balance Equity |
| Purchase | 1 × `purchase_in` (+qty at unit cost) | weighted-average recalc | Dr Inventory / Cr Cash or AP |
| Sale | 1 × `sale_out` (−qty at current avg) | qty −= , avg unchanged | Dr COGS / Cr Inventory (+ revenue entry) |
| Transfer | 2 rows: `transfer_out` (source, −), `transfer_in` (dest, +) at same unit cost | source −=, dest += | **None** |
| Sales return | 1 × `sales_return_in` (+qty at original `sale_items.unit_cost`) | qty += at historical cost | Reverse revenue/tax, Dr Inventory / Cr COGS |
| Purchase return | 1 × `purchase_return_out` (−qty) | qty −= | Dr AP / Cr Inventory |
| Adjustment | `adjustment_in` / `adjustment_out` (±qty) | qty ±= | Dr/Cr Inventory vs Adjustment account |

Weighted average formula on purchase:
`new_avg = (old_qty × old_avg + in_qty × unit_cost) / (old_qty + in_qty)`

---

## 7. Accounting Posting Map

| # | Transaction | Debit | Credit |
|---|-------------|-------|--------|
| 1 | Sale — cash portion | Cash / Bank (received) | Sales Revenue |
| 2 | Sale — credit portion | Accounts Receivable | Sales Revenue |
| 3 | Sale — VAT (if enabled) | AR or Cash | VAT Payable |
| 4 | Sale — cost of goods | Cost of Goods Sold | Inventory Control |
| 5 | Customer due collection | Cash / Bank | Accounts Receivable |
| 6 | Purchase — cash portion | Inventory Control | Cash / Bank |
| 7 | Purchase — credit portion | Inventory Control | Accounts Payable |
| 8 | Purchase payment | Accounts Payable | Cash / Bank |
| 9 | Courier COD becomes collectible | Courier Receivable | Accounts Receivable (transfer, no double count) |
| 10 | Courier settlement — funds | Cash / Bank | Courier Receivable |
| 11 | Courier settlement — charges | Courier Charges Expense | Courier Receivable / Cash |
| 12 | Sales return — revenue | Sales Returns (contra) | AR or Cash |
| 13 | Sales return — tax | VAT Payable | AR or Cash |
| 14 | Sales return — inventory | Inventory Control | Cost of Goods Sold |
| 15 | Expense payment | Expense Category account | Cash / Bank |
| 16 | Opening balance | Inventory / AR / Cash | Opening Balance Equity |

**Invariant:** for each journal, Σ debit = Σ credit enforced before commit. Failing postings roll back and raise `FinancialException`.

---

## 8. Migration & Seeder Plan (Phase 1)

Migrations ordered by dependency:
1. `tenants`, `plans`, `subscriptions`, `users`, `tenant_users`, `roles`, `permissions`, `role_permissions`, `user_roles`, `audit_logs`
2. `accounts`, `accounting_settings`, `fiscal_periods`, `number_sequences`, `idempotency_keys`
3. Master data (categories → sub_categories, units, warehouses, products, customers, suppliers, couriers, payment_methods, expense_categories, courier_categories)
4. `company_profiles`, `invoice_settings`, `tax_settings`
5. `stock_balances`, `stock_movements`, `stock_adjustments`
6. `sales`, `sale_items`, `sale_payments`, `courier_shipments`, `sales_returns`, `sales_return_items`
7. `purchases`, `purchase_items`, `purchase_payments`
8. `warehouse_transfers`, `warehouse_transfer_items`
9. `customer_due_collections`, `courier_collections`, `courier_transactions`, `collection_allocations`
10. `journal_entries`, `journal_lines`, `customer_ledger`, `supplier_ledger`, `courier_ledger`, `payment_transactions`, `expenses`

Seeders: `PlanSeeder`, `PermissionSeeder`, `RoleSeeder`, `SuperAdminSeeder`, `ChartOfAccountsSeeder` (template per new tenant via `TenantCreated` event), `DemoTenantSeeder` (development only).

---

## 9. Notes

- MariaDB 10.11 is used locally; avoid MySQL-8-only syntax (e.g. `CHECK` enforcement differences, invisible indexes).
- Implemented schema: **64 tables** including Laravel system tables. All domain tables are InnoDB with `utf8mb4`.
- spatie permission tables use `tenant_id` as the team foreign key (`config/permission.php`), so role assignments are tenant-scoped.
- `personal_access_tokens.tenant_id` stores the server-side active company binding; clients never supply it.
- Financial columns use `DECIMAL(18,4)`; bcmath enforces debit=credit in `JournalPoster`.
- No oversized/duplicated structures: ledger balances are derived from movements; party current balances are cached and reconciled, not authoritative.
