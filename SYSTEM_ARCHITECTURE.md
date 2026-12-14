# SYSTEM ARCHITECTURE

> Multi-Tenant SaaS Inventory Management System — Architecture Proposal & Technology Confirmation
> Status: **Approved 2026-12-14 — Phase 1 in progress**

---

## 1. Guiding Principles

1. Accounting and stock accuracy outrank UI polish; both are enforced on the **backend**.
2. Tenant isolation is enforced server-side and is impossible to bypass from the client.
3. Every financial event posts a balanced double-entry journal — no exceptions.
4. No hardcoded demo data in production paths; every number comes from the database.
5. Menu hierarchy is fixed exactly as specified; no new main menus.
6. Nothing is deleted that has transaction history — deactivate instead.

---

## 2. Technology Confirmation

| Layer | Specified | Confirmation | Notes |
|-------|-----------|--------------|-------|
| Frontend | Vue 3 Composition API, Vite, Tailwind, Pinia, Vue Router, Axios, Lucide | **Confirmed** | No change. |
| Backend | Laravel, REST API, Auth, RBAC, Form Requests, Services, Transactions, Policies, Middleware | **Confirmed** | Laravel 12 (PHP 8.3). |
| Database | MySQL, InnoDB, FKs, indexes, transactions | **Confirmed with note** | Local XAMPP provides **MariaDB 10.11** (wire-compatible, InnoDB). Same SQL surface; document in deployment. Production VPS can use MySQL 8.0. |
| Environment | Windows, VS Code, XAMPP, Git/GitHub | **Confirmed** | Use XAMPP PHP binary explicitly (see §11). |
| Deploy | Linux VPS, Apache/Nginx | **Confirmed** | Nginx + PHP-FPM recommended (Apache alternative documented). |

**No framework substitutions proposed.**

Supporting packages proposed for approval (all standard, well-maintained):
- `laravel/sanctum` — API tokens for SPA auth.
- `spatie/laravel-permission` — roles/permissions with team (tenant) scope. *(Alternative: hand-rolled RBAC tables. Recommendation: use the package for correctness.)*
- `maatwebsite/excel` — Excel export.
- `barryvdh/laravel-dompdf` — PDF export. *(Alternative: browser print-to-PDF via print CSS; both will be supported.)*
- `phpunit` — tests. Pest is an optional alternative.

---

## 3. Repository Structure (Monorepo)

```
business inventory/
├── backend/                 Laravel application
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/V1/
│   │   │   ├── Requests/
│   │   │   ├── Resources/
│   │   │   └── Middleware/
│   │   ├── Models/
│   │   ├── Services/          Business logic (Sales, Purchase, Stock, Accounting, ...)
│   │   ├── Policies/
│   │   ├── Events/  Listeners/
│   │   └── Support/           TenantContext, Money, Numbering, JournalPoster
│   ├── database/migrations/   All schema
│   ├── database/seeders/
│   ├── routes/api.php         /api/v1/*
│   ├── tests/Feature  tests/Unit
│   └── public/                Apache/Nginx docroot
├── frontend/                  Vue 3 + Vite SPA
│   ├── src/
│   │   ├── api/               Axios instance + endpoint modules
│   │   ├── components/ui/     Design system
│   │   ├── components/layout/ Sidebar, Topbar, Shell
│   │   ├── views/             One folder per menu
│   │   ├── stores/            Pinia
│   │   ├── router/
│   │   └── composables/
│   └── dist/                  Production build (deployed with backend or served separately)
├── docs/                      Generated API docs (if not in backend)
├── DEVELOPMENT_PROGRESS.md
├── REQUIREMENTS_CHECKLIST.md
├── SYSTEM_ARCHITECTURE.md
└── DATABASE_DOCUMENTATION.md
```

**Decision needed:** monorepo (above) vs. two separate GitHub repos. Recommendation: **monorepo** — single versioned source of truth for a tightly coupled system.

---

## 4. Multi-Tenancy & Isolation Strategy

- Shared database, shared tables, every business table carries `tenant_id`.
- `users` are global identities. Membership is in `tenant_users (tenant_id, user_id, status)`.
- `user_roles (user_id, role_id, tenant_id)` scopes a role to a tenant.
- Login returns a token plus the list of authorized tenants.
- Client calls `POST /api/v1/tenant/select { tenant_id }`. Server **validates membership**, stores active tenant in a signed server-side session/token claim (not a client-trusted header).
- `ResolveTenant` middleware loads `TenantContext` for every `/api/v1` request.
- All Eloquent models use a global scope `TenantScope` keyed on `TenantContext::id()`.
- All writes set `tenant_id` from `TenantContext`, never from request payload.
- Cross-tenant ID tampering → 403. Super admin platform routes are separate (`/api/v1/platform/*`) and audited.
- Super admin does not implicitly see tenant data; "support view" (if enabled) requires an explicit audited impersonation session.

**Decision needed:** confirm this tenant-selection model and super-admin scope.

---

## 5. Auth & RBAC

- Sanctum token auth (SPA cookie or bearer). Password hashing via bcrypt/argon.
- Permissions named `module.action`, e.g. `sales.create`, `sales.reverse`, `reports.profit.view`, `admin.users.manage`.
- Roles: `super_admin` (platform, global), `company_admin` (all tenant perms), `company_staff` (configurable subset). Company admins can create roles and assign permissions but cannot escalate beyond their own.
- Sensitive actions (reverse, cancel, negative stock, period close) require explicit extra permissions.
- Policies: `SalePolicy`, `PurchasePolicy`, `ProductPolicy`, etc. Middleware: `permission:<slug>`, `tenanted`, `tenant.permission`.
- Frontend mirrors permissions for UI hiding **only** — server remains authoritative.

---

## 6. Backend Layer Separation

```
Controller → FormRequest (validate/authz) → Service (transaction + lock + journal) → Model/Repository → API Resource
```
- Controllers stay thin. Services own transactions, stock updates, journal posting.
- `DB::transaction()` on every multi-record operation; `lockForUpdate()` on stock rows/payment rows for concurrency.
- Idempotency: `Idempotency-Key` header + `idempotency_keys` table; duplicate posting returns original result.
- Audit: `audit_logs` plus per-entity `created_by/updated_by`.
- Exceptions: domain `FinancialException` / `StockException` bubble to a consistent JSON error handler.

---

## 7. Frontend Architecture

- **Design tokens** in Tailwind config: navy primary scale, neutral grays, semantic success/warn/danger, spacing/radius/shadow scale. One source of truth.
- **Layout**: persistent collapsible sidebar (exact menu tree), topbar (tenant switcher, search, notifications, user menu), breadcrumbs, content area.
- **Design system components** (reusable, documented in Storybook-like page or a `/ui-kit` dev route):
  `BaseButton`, `BaseInput`, `BaseSelect` (searchable), `BaseDatePicker`, `BaseTable` (sort/search/paginate/empty/loading), `BaseModal`, `BaseDrawer`, `BaseCard`, `BaseBadge`, `BaseAlert`, `BaseDropdown`, `BasePagination`, `FormSection`, `StatCard`, `ConfirmDialog`.
- **State**: Pinia stores — `auth`, `tenant`, `ui`, `settings`; server data via composables per module.
- **Forms**: schema-driven validation messages, dynamic product row component shared by Sale/Purchase/Transfer/Return.
- **Invoice/receipt**: dedicated print-only Vue component + `@media print` CSS; app shell hidden when printing.
- **Charts**: lightweight chart lib (e.g. Chart.js / ApexCharts) — **decision needed** on library (recommend Chart.js for small footprint).

---

## 8. Accounting Engine Design

- Tenant-scoped `accounts` COA seeded from a template: Cash, Bank, Accounts Receivable, Inventory Control, Accounts Payable, VAT Payable, Sales Revenue, Sales Returns, COGS, Courier Receivable, Courier Charges Expense, Operating Expenses, Opening Balance Equity.
- `accounting_settings` holds tenant-specific account mapping, tax on/off + rate, valuation method (`weighted_average`), fiscal year start month, decimal precision (4).
- `JournalPoster::post()` accepts lines, asserts `sum(debit) === sum(credit)` (using integer minor units or `bcmath`), inserts `journal_entries` + `journal_lines`, updates party ledgers with running balances, all in one transaction.
- Posted journals are immutable. Corrections create reversal entry (`reversal_of_id`) + new adjustment.
- Reconciliation service runs after each posting and on demand; mismatch throws and logs.
- Posting map is specified in `DATABASE_DOCUMENTATION.md §7`.

**Decisions needed:** VAT/tax default **off** (configurable) — confirm. Currency default **BDT** — confirm. Fiscal year **July–June** vs **Jan–Dec** — confirm.

---

## 9. Inventory Engine Design

- `stock_balances` (tenant, warehouse, product) holds `quantity`, `average_cost`, `total_value`.
- `stock_movements` is the immutable ledger: every in/out records signed quantity, unit cost, balance after, source reference.
- Weighted average: on purchase `new_avg = (old_qty*old_avg + in_qty*in_cost) / (old_qty + in_qty)`. Sales/returns use the average at posting time and store `unit_cost` on the line — historical costs never recalculated.
- Transfers decrement source and increment destination at the same cost, atomically, with no journal.
- Negative stock blocked unless actor has `stock.negative_override` (logged).

---

## 10. API Architecture

Base: `/api/v1`. Consistent envelope:
```json
{ "success": true, "data": {...}, "meta": {...}, "message": "..." }
```
Errors:
```json
{ "success": false, "message": "...", "errors": {...}, "code": "VALIDATION_ERROR" }
```
Groups: `auth`, `tenant`, `dashboard`, `sales`, `purchases`, `due-collections`, `warehouse-transfers`, `sales-returns`, `products`, `customers`, `reports`, `admin`, `platform`.
Docs: OpenAPI 3.1 spec generated/maintained in Phase 1/9.

---

## 11. Local & Production Environment

**Local (this machine):**
- Backend: **Apache vhost** on the running XAMPP pointing to `backend/public` (port 8080 to avoid clashing with existing htdocs sites). `artisan serve` is not used.
- Frontend: Vite dev server on 5173, proxy `/api` → the Apache backend.
- DB: MariaDB `inventory_saas`, dedicated user.
- Use **XAMPP PHP** (`D:\Xampp\php\php.exe`) for all Composer/Artisan commands — the PHP on PATH is a different install lacking `pdo_mysql`.
- Enable `extension=gd`, `extension=intl`, `extension=zip` in `D:\Xampp\php\php.ini` (DLLs are present) during Phase 1.
- npm on PowerShell requires `npm.cmd` or process-scope execution-policy bypass.

**Production (Linux VPS):**
- Nginx + PHP-FPM 8.3, MySQL 8.0, HTTPS (Let's Encrypt), `frontend/dist` served by Nginx, `/api` proxied to PHP-FPM.
- `.env` with secrets, `APP_DEBUG=false`, queue worker for reports/emails, scheduled backups.

---

## 12. Risks & Mitigations

| Risk | Mitigation |
|------|-----------|
| MariaDB vs MySQL wording | Document; use portable SQL/InnoDB; avoid MySQL-only features. |
| Missing PHP exts | Enable gd/intl/zip in Phase 1 before installs. |
| Financial precision | Use DECIMAL(18,4) + bcmath; integer minor units in journal assertions. |
| Concurrent stock/payment races | `lockForUpdate` + transactions + idempotency keys. |
| Scope creep / menu drift | Fixed menu config file; checklist enforcement. |

---

## 13. Approved Decisions (2026-12-14)

| # | Decision | Resolution |
|---|----------|------------|
| 1 | Proceed to Phase 1 | **Approved** |
| 2 | Repo layout | Separate `backend/` and `frontend/` folders in **one Git repository** (monorepo). |
| 3 | Tenant context | **Server-side `/tenant/select`** — membership validated server-side. |
| 4 | RBAC | **`spatie/laravel-permission`** with tenant/team scoping. |
| 5 | Currency / Fiscal year | **BDT, July–June** fiscal year; tenant-configurable. |
| 6 | UI language | **English only.** |
| 7 | VAT/tax | **Off by default, configurable per tenant.** |
| 8 | Local dev | **Running XAMPP** (Apache + MariaDB). Backend via Apache vhost → `backend/public`; frontend via Vite. |
| 9 | Super admin | Platform-only; no implicit tenant access. |
| 10 | Chart library | Chart.js. |
| 11 | Courier/expense categories | Separate configurable master tables under Admin Setup (no new main menus). |
| 12 | Excel/PDF | `maatwebsite/excel` + `laravel-dompdf` + browser print CSS. |
