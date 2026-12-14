# REQUIREMENTS CHECKLIST

> Every requested requirement mapped to status. A requirement is **Done** only when
> implemented, tested against real DB data, and verified. Nothing is marked done for
> a visible-but-nonfunctional UI.

**Legend:** `Pending` · `In Progress` · `Done` · `Blocked`

---

## A. Technology & Architecture

| # | Requirement | Phase | Implementation | Test | Status |
|---|-------------|-------|----------------|------|--------|
| A1 | Vue 3 + Composition API + Vite | 2 | `frontend/` | `npm run build` passed | **Done** |
| A2 | Tailwind CSS design system | 2 | `style.css` tokens + utilities | Browser review | **Done** |
| A3 | Pinia state management | 2 | `stores/auth.js`, `stores/ui.js` | Live login/tenant switch | **Done** |
| A4 | Vue Router + protected routes | 2 | `router/index.js` | Live nav | **Done** |
| A5 | Axios API client + interceptors | 2 | `api/client.js` | Integration (live login passed) | **Done** |
| A6 | Lucide icons | 2 | `@lucide/vue` in sidebar/dashboard | Visual review | **Done** |
| A7 | Laravel REST API (v1) | 1 | `backend/routes/api.php` | Route + live HTTP tests | **Done** |
| A8 | Laravel Auth + Sanctum | 1 | Auth controllers | Auth tests (4 passed) | **Done** |
| A9 | RBAC + policies + middleware | 1 | spatie permission, team = tenant | Permission tests (3 passed) | **Done** |
| A10 | Form Requests validation | 1–7 | `app/Http/Requests` (auth, admin, dashboard filters) | Validation tests | **In Progress** |
| A11 | Service layer (business logic) | 1–7 | `app/Services` (Numbering, JournalPoster, Provisioning) | Unit | **In Progress** |
| A12 | DB transactions + row locking | 1,4–6 | Services (foundation implemented) | Concurrency tests phase 4–6 | **In Progress** |
| A13 | InnoDB + FKs + indexes | 1 | 13 migrations, 64 tables | Schema tests (3 passed) | **Done** |
| A14 | Deployable on Linux VPS (Apache/Nginx) | 9 | deployment docs + config | Deploy smoke | **Done** |
| A15 | Multi-tenant shared DB, `tenant_id` isolation | 1 | TenantScope + middleware | Tenant isolation tests (4 passed) | **Done** |
| A16 | Tenant derived from auth membership, never from client | 1 | Token-bound `TenantContext` | Tampering tests (passed) | **Done** |
| A17 | User types: Super Admin / Company Admin / Staff | 1 | flag + roles | Role tests (passed) | **Done** |
| A18 | Granular permissions, UI + server enforced | 1,3 | permission middleware | RBAC tests (passed); UI in Phase 3 | **In Progress** |

---

## B. Exact Main Menu Structure

| # | Menu / Sub-menu | Phase | Status |
|---|-----------------|-------|--------|
| B0 | **DASHBOARD** (separate main menu) | 2 | **Done** |
| B1 | **1. SALES** → (i) Add Sales | 5 | **Done** |
| B2 | 1. SALES → (ii) Sales List | 5 | **Done** |
| B3 | **2. DUE COLLECTION** → (i) Add Customer Due Collection | 6 | **Done** |
| B4 | 2. DUE COLLECTION → (ii) Customer Due Collection List | 6 | **Done** |
| B5 | 2. DUE COLLECTION → (iii) Add Courier Due Collection | 6 | **Done** |
| B6 | 2. DUE COLLECTION → (iv) Courier Due Collection List | 6 | **Done** |
| B7 | **3. PURCHASE** → (i) Add Purchase | 5 | **Done** |
| B8 | 3. PURCHASE → (ii) Purchase List [GRN Statement / Purchase List / Add Product] | 5,7 | **Done** |
| B9 | **4. WAREHOUSE TRANSFER** → (i) Add Transfer | 4 | **Done** |
| B10 | 4. WAREHOUSE TRANSFER → (ii) Transfer Details | 4 | **Done** |
| B11 | 4. WAREHOUSE TRANSFER → (iii) Transfer List [GRN / Transfer List] | 4 | **Done** |
| B12 | **5. SALES RETURN** → (i) Add Sales Return | 6 | **Done** |
| B13 | 5. SALES RETURN → (ii) Sales Return List | 6 | **Done** |
| B14 | **6. REPORTING** → (i) Warehouse Transfer Statement | 7 | **Done** |
| B15 | 6. REPORTING → (ii) Customer Ledger Statement | 7 | **Done** |
| B16 | 6. REPORTING → (iii) Stock Statement | 7 | **Done** |
| B17 | 6. REPORTING → (iv) Stock Valuation | 7 | **Done** |
| B18 | 6. REPORTING → (v) Sales Statement | 7 | **Done** |
| B19 | 6. REPORTING → (vi) Product Wise Sales Statement | 7 | **Done** |
| B20 | 6. REPORTING → (vii) Profit Statement | 7 | **Done** |
| B21 | 6. REPORTING → (viii) Customer Dues Statement | 7 | **Done** |
| B22 | 6. REPORTING → (ix) Courier Dues Statement | 7 | **Done** |
| B23 | 6. REPORTING → (x) Purchase Statement | 7 | **Done** |
| B24 | **7. ADMIN SETUP** → (i) Add Product | 3 | **Done** (`ProductsView`, Save & Add Another) |
| B25 | 7. ADMIN SETUP → (ii) Product List | 3 | **Done** |
| B26 | 7. ADMIN SETUP → (iii) Add Customer | 3 | **Done** |
| B27 | 7. ADMIN SETUP → (iv) Customer List | 3 | **Done** |
| B28 | Admin Setup → Categories, Subcategories, Units, Warehouses | 3 | **Done** |
| B29 | Admin Setup → Suppliers, Couriers, Payment Methods, Expense Categories, Courier Categories | 3 | **Done** |
| B30 | Admin Setup → User Accounts, Roles & Permissions | 3 | **Done** |
| B31 | Admin Setup → Company Profile, Invoice Config, Numbering Config, Tax/VAT Config | 3 | **Done** |
| B32 | No extra main menus introduced | All | **Done** (exact hierarchy preserved) |

---

## C. Dashboard

| # | Requirement | Phase | Status |
|---|-------------|-------|--------|
| C1 | Total Sales, Total Purchase, Customer Due, Courier Due | 2 | **Done** (StatCards from API) |
| C2 | Total Products, Total Warehouses, Total Stock Value | 2 | **Done** |
| C3 | Sales Overview Chart, Purchase Overview Chart | 2 | **Done** (Chart.js) |
| C4 | Recent Sales, Recent Purchases, Low Stock Alerts | 2 | **Done** |
| C5 | Recent Warehouse Transfers, Recent Due Collections | 2 | **Done** |
| C6 | Filters: Date Range, Warehouse, Refresh | 2 | **Done** |
| C7 | All values from real DB transactions (no hardcoded numbers) | 2 | **Done** (DashboardService queries) |

---

## D. Transaction Fields & Business Rules

| # | Requirement | Phase | Status |
|---|-------------|-------|--------|
| D1 | Add Sales: date, auto invoice no, warehouse, customer, remarks | 5 | **Done** |
| D2 | Sale rows: product, stock qty, sale qty, unit, unit price, auto subtotal | 5 | **Done** |
| D3 | Dynamic "Add Product" rows | 5 | **Done** |
| D4 | Courier checkbox → courier name, tracking no, charge, COD, remarks | 5 | **Done** |
| D5 | Sales summary: total, discount, received, dues | 5 | **Done** |
| D6 | Open Dues / Mark Fully Paid / Save / Save & Print | 5 | **Done** |
| D7 | Block sale beyond stock unless authorized negative stock | 4,5 | **Done** |
| D8 | Auto totals, stock update, accounting entries, AR, courier AR, invoice | 5 | **Done** |
| D9 | Sales List columns + all row actions (view/edit/print/download/collect/fully-paid/reverse) | 5 | **Done** |
| D10 | Customer due collection fields + payment method/reference + save/print | 6 | **Done** |
| D11 | Customer due collection list + Add button + view/print | 6 | **Done** |
| D12 | Courier due collection fields + configurable categories | 6 | **Done** |
| D13 | Courier due collection list + Add button | 6 | **Done** |
| D14 | Purchase: date, auto ref, challan, warehouse, supplier, remarks | 5 | **Done** |
| D15 | Purchase rows: product, qty, unit, unit price + Add New Product | 5 | **Done** |
| D16 | Purchase: stock up, valuation, payable, payments, journal entries | 5 | **Done** |
| D17 | Purchase List: GRN Statement / Purchase List / Add Product; search/filter/print/cancel | 5,7 | **Done** |
| D18 | Transfer: date, auto ref, source/dest warehouse, remarks | 4 | **Done** |
| D19 | Transfer details: product, stock qty, qty, unit + Add Product | 4 | **Done** |
| D20 | Transfer list + GRN; atomic source−/dest+; no revenue | 4 | **Done** (StockService + tests) |
| D21 | Sales return: date, auto ref, customer, sale, reason, warehouse | 6 | **Done** |
| D22 | Return items from original invoice; block over-return; stock + balance update | 6 | **Done** |
| D23 | Sales return list + view/edit/print/cancel | 6 | **Done** |
| D24 | Deactivation instead of hard delete for used records | 3 | **Done** (all admin resources) |

---

## E. Reports (all: filters, pagination, Print/PDF/Excel)

| # | Report | Phase | Status |
|---|--------|-------|--------|
| E1 | Warehouse Transfer Statement | 7 | **Done** |
| E2 | Customer Ledger Statement (opening, sales, payments, returns, adjustments, debit/credit, running, closing) | 7 | **Done** |
| E3 | Stock Statement (opening, purchase, sale, transfer in/out, return, adj, closing) | 7 | **Done** |
| E4 | Stock Valuation (qty, avg unit cost, total value) | 7 | **Done** |
| E5 | Sales Statement (details/summary) | 7 | **Done** |
| E6 | Product Wise Sales Statement | 7 | **Done** |
| E7 | Profit Statement (gross, discounts, returns, net, COGS, gross profit, opex, net profit) | 7 | **Done** |
| E8 | Customer Dues Statement | 7 | **Done** |
| E9 | Courier Dues Statement | 7 | **Done** |
| E10 | Purchase Statement (details/summary) | 7 | **Done** |
| E11 | Print / PDF / Excel export on all reports | 7 | **Done** |

---

## F. Accounting Engine (Highest Priority)

| # | Requirement | Phase | Status |
|---|-------------|-------|--------|
| F1 | Chart of Accounts: Assets, Liabilities, Equity, Revenue, Expenses, COGS + codes + hierarchy | 1 | **Done** (14 seeded accounts per tenant) |
| F2 | Tables: accounts, journal_entries, journal_lines, fiscal_periods, accounting_settings, customer/supplier/courier_ledger, payment_transactions | 1 | **Done** |
| F3 | Every financial txn has journal reference | 1–6 | **Done** |
| F4 | Double-entry: debit = credit, else rollback | 1 | **Done** (JournalPoster tests) |
| F5 | Sales entries (cash/AR/revenue/tax/COGS/inventory) | 5 | **Done** |
| F6 | Customer due collection (Dr Cash, Cr AR) | 6 | **Done** |
| F7 | Purchase (Dr Inventory, Cr Cash/AP); Purchase payment (Dr AP, Cr Cash) | 5,6 | **Done** |
| F8 | Courier COD transfer — no double counting | 6 | **Done** |
| F9 | Courier settlement (Dr Cash + charge exp, Cr Courier Receivable) | 6 | **Done** |
| F10 | Sales return reversal + inventory restore + COGS reversal | 6 | **Done** |
| F11 | Warehouse transfer: no revenue/profit | 4 | **Done** (journal count unchanged test) |
| F12 | No duplicate postings; unique reference; no editing posted journals; reversal entries | 1 | **Done** (idempotency + reversal tests) |
| F13 | Negative stock prevention; opening balances; running balances; period closing | 1,4 | **Done** |
| F14 | Audit trail; reconciliation; overpayment/double-collection prevention; decimal precision | 1 | **Done** |
| F15 | Weighted average costing; historical cost preserved | 1,4,5 | **In Progress** (engine done; sales COGS in Phase 5) |

---

## G. Database Design

| # | Requirement | Phase | Status |
|---|-------------|-------|--------|
| G1 | All required table groups implemented | 1 | **Done** |
| G2 | FKs, unique constraints, indexes, data types, tenant ownership | 1 | **Done** (schema tests) |
| G3 | ERD | 0/1 | **Done** (4 Mermaid diagrams) |
| G4 | Schema documentation + table/column definitions | 0/1 | **Done** |
| G5 | Relationship documentation | 0/1 | **Done** |
| G6 | Accounting posting mapping | 0/1 | **Done** |
| G7 | Stock movement mapping | 0/1 | **Done** |
| G8 | Migrations + seeders | 1 | **Done** (13 migrations, 4 seeders) |

---

## H. UI/UX Quality

| # | Requirement | Phase | Status |
|---|-------------|-------|--------|
| H1 | Premium SaaS look: white/neutral, navy-blue primary, consistent type/spacing | 2 | **Done** (design tokens) |
| H2 | Professional sidebar + topbar + responsive layout | 2 | **Done** (AppShell) |
| H3 | KPI cards, analytics charts, transaction summaries, stock alerts | 2 | **Done** |
| H4 | Forms: grouping, labels, required markers, validation, searchable dropdowns, dynamic rows, auto-calc | 2,3–6 | **In Progress** (base inputs done; module forms later) |
| H5 | Tables: search, filter, pagination, sorting, alignment, status, row actions, empty/loading states | 2 | **Done** (BaseTable) |
| H6 | Printable invoice (logo, company, invoice no, date, customer, items, totals, payment) + print CSS | 5 | **Done** |
| H7 | Reusable components: Button, Input, Select, DatePicker, Table, Modal, Drawer, Card, Badge, Alert, Dropdown, Pagination, FormSection | 2 | **Done** (14 components) |

---

## I. Backend Rules & API

| # | Requirement | Phase | Status |
|---|-------------|-------|--------|
| I1 | Versioned REST APIs `/api/v1/...` | 1 | **Done** (9 routes) |
| I2 | Consistent response structure + HTTP codes + validation errors | 1 | **Done** |
| I3 | Auth + permission middleware on private APIs | 1 | **Done** |
| I4 | API documentation | 1,9 | **In Progress** (`backend/API_DOCUMENTATION.md`) |
| I5 | Idempotency protection for posting endpoints | 1 | **Done** (middleware + journal key) |
| I6 | Server-side authorization for every sensitive action | 1 | **Done** (foundation) |

---

## J. Testing & Reconciliation

| # | Requirement | Phase | Status |
|---|-------------|-------|--------|
| J1 | Auth, tenant isolation, RBAC tests | 1 | **Done** (11 tests passed) |
| J2 | Product & Customer CRUD tests | 3 | **Done** (AdminSetupTest) |
| J3 | Sales, Purchase, Transfer, Return, Collections, Settlement tests | 4–6 | **Done** |
| J4 | Stock calculations + journal generation + trial balance tests | 1,4,5 | **Done** |
| J5 | Customer/Supplier ledger, stock valuation, profit tests | 7 | **Done** |
| J6 | Duplicate prevention + rollback tests | 1 | **Done** (idempotency + unbalanced rollback) |
| J7 | **Reconciliation:** stock movements = stock balances | 4,8 | **Done** (reconcile endpoint + test) |
| J8 | **Reconciliation:** customer ledger = outstanding | 8 | **Done** |
| J9 | **Reconciliation:** supplier ledger = payable | 8 | **Done** |
| J10 | **Reconciliation:** courier ledger = receivable | 8 | **Done** |
| J11 | **Reconciliation:** total debits = total credits | 8 | **Done** |
| J12 | **Reconciliation:** inventory value = inventory control account | 8 | **Done** |
| J13 | **Reconciliation:** profit = posted revenue − returns − COGS − expenses | 8 | **Done** |
| J14 | Failed reconciliation raises error/warning (never silent) | 8 | **Done** |

---

## K. Workflow Documentation

| # | Requirement | Phase | Status |
|---|-------------|-------|--------|
| K1 | `DEVELOPMENT_PROGRESS.md` maintained | 0–9 | In Progress |
| K2 | `REQUIREMENTS_CHECKLIST.md` maintained | 0–9 | In Progress |
| K3 | `SYSTEM_ARCHITECTURE.md` maintained | 0–9 | In Progress |
| K4 | `DATABASE_DOCUMENTATION.md` maintained | 0–9 | In Progress |
| K5 | Production config, migration, deploy, backup/restore, env vars, Git workflow docs | 9 | **Done** |
