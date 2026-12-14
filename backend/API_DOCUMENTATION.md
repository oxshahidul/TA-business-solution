# API Documentation — v1

Base URL (local XAMPP): `http://localhost:8080/api/v1`

## Response Envelope

Success:
```json
{ "success": true, "data": { }, "message": "...", "meta": { } }
```

Error:
```json
{ "success": false, "message": "...", "code": "VALIDATION_ERROR", "errors": { } }
```

Status codes: `200` OK, `201` Created, `401` Unauthenticated, `403` Forbidden,
`404` Not found, `422` Validation / business rule, `500` Unexpected.

Business-rule failures use code `BUSINESS_RULE_ERROR` (unbalanced journals,
insufficient stock, over-return, double collection).

## Authentication

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/auth/login` | No | Returns bearer token, user, authorized companies |
| POST | `/auth/logout` | Yes | Revokes the current token |
| GET | `/auth/me` | Yes | User, companies, permissions, roles for active tenant |
| GET | `/tenants` | Yes | Companies the user is an active member of |
| POST | `/tenant/select` | Yes | Binds an authorized company to the token **server-side** |
| GET | `/tenant/current` | Yes | Active company details |

Example login body:
```json
{ "email": "admin@inventory.test", "password": "ChangeMe123!" }
```

Example `tenant/select` body:
```json
{ "tenant_id": 1 }
```

All authenticated requests send: `Authorization: Bearer <token>` and `Accept: application/json`.

Tenant context is **never** read from query strings, body fields or headers. It is
resolved from the token binding by `ResolveTenant` middleware and validated against
`tenant_users` membership on every request.

## SaaS Platform (Super Admin only)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/platform/tenants` | List companies (search, per_page) |
| POST | `/platform/tenants` | Create + provision a company (COA, settings, numbering, warehouse, admin) |

## Dashboard & Lookups (Tenant-scoped)

| Method | Endpoint | Permission | Description |
|--------|----------|------------|-------------|
| GET | `/dashboard` | `dashboard.view` | KPIs, sales/purchase charts, recent transactions, low stock. Filters: `from`, `to`, `warehouse_id` |
| GET | `/lookups/warehouses` | — | Active warehouses for filters/forms |

## Diagnostic

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/ping` | Returns the active `tenant_id` (used by isolation tests) |

## Admin Setup (Tenant-scoped)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/admin/{resource}?search&is_active&per_page` | List master-data records |
| GET | `/admin/{resource}/{id}` | View one record |
| POST | `/admin/{resource}` | Create (auto code, optional image upload) |
| PUT | `/admin/{resource}/{id}` | Update |
| DELETE | `/admin/{resource}/{id}` | **Deactivate** (never hard-delete) |
| GET / POST / PUT / DELETE | `/admin/users...` | Tenant user management + role assignment |
| GET / POST / PUT | `/admin/roles`, `/admin/permissions` | Roles and permission catalogue |
| GET / PUT | `/admin/settings/{company|invoice|tax|numbering}` | Company configuration |

`{resource}` ∈ `products`, `customers`, `categories`, `sub-categories`, `units`,
`warehouses`, `suppliers`, `couriers`, `payment-methods`, `expense-categories`,
`courier-categories`. Permissions are derived from resource + HTTP verb
(e.g. `sub-categories` + POST → `sub_categories.create`).

## Inventory & Warehouse Transfers (Tenant-scoped)

| Method | Endpoint | Permission | Description |
|--------|----------|------------|-------------|
| POST | `/inventory/opening-stock` | `stock.adjust` | Record opening stock (balanced journal posted) |
| GET | `/inventory/stock-balances` | `stock.view` | Current balances per warehouse/product |
| GET | `/inventory/stock-movements` | `stock.view` | Immutable movement ledger |
| GET | `/inventory/valuation` | `stock.view` | Quantity, weighted-average cost, total value |
| GET | `/inventory/reconcile` | `stock.view` | Ledger vs balance mismatch report |
| GET | `/warehouse-transfers` | `transfers.view` | List transfers (filters: from, to, warehouses) |
| GET | `/warehouse-transfers/{id}` | `transfers.view` | Transfer with items |
| GET | `/warehouse-transfers/grn` | `transfers.view` | Goods received statement |
| POST | `/warehouse-transfers` | `transfers.create` | Atomic transfer; no journal posted |

## Planned in later phases

`/dashboard`, `/sales`, `/purchases`, `/due-collections`, `/warehouse-transfers`,
`/sales-returns`, `/products`, `/customers`, `/reports`, `/admin`, `/platform/subscriptions`.

Posting endpoints will require an `Idempotency-Key` header; retries with the same
key return the original response instead of posting twice.
