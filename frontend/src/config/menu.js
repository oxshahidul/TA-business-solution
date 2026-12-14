import {
  BadgeDollarSign,
  Banknote,
  Boxes,
  ChartNoAxesCombined,
  ClipboardList,
  FileClock,
  FilePlus2,
  FileText,
  HandCoins,
  LayoutDashboard,
  Package,
  PackageCheck,
  PackageMinus,
  PackagePlus,
  RotateCcw,
  Settings2,
  ShoppingCart,
  Store,
  Truck,
  Undo2,
  Users,
  Warehouse,
} from '@lucide/vue'

/**
 * The exact main-menu hierarchy requested by the business.
 * Items without a route are shown as planned (they are never presented as
 * working buttons). `phase` tells the user when each module arrives.
 */
export const menu = [
  {
    label: 'Dashboard',
    icon: LayoutDashboard,
    route: '/dashboard',
    permission: 'dashboard.view',
    available: true,
  },
  {
    label: '1. Sales',
    icon: ShoppingCart,
    children: [
      { label: '(i) Add Sales', route: '/sales?mode=add', permission: 'sales.create', available: true },
      { label: '(ii) Sales List', route: '/sales?mode=list', permission: 'sales.view', available: true },
    ],
  },
  {
    label: '2. Due Collection',
    icon: HandCoins,
    children: [
      { label: '(i) Add Customer Due Collection', route: '/due-collections/customer?mode=add', permission: 'due_collections.create', available: true },
      { label: '(ii) Customer Due Collection List', route: '/due-collections/customer?mode=list', permission: 'due_collections.view', available: true },
      { label: '(iii) Add Courier Due Collection', route: '/due-collections/courier?mode=add', permission: 'courier_collections.create', available: true },
      { label: '(iv) Courier Due Collection List', route: '/due-collections/courier?mode=list', permission: 'courier_collections.view', available: true },
    ],
  },
  {
    label: '3. Purchase',
    icon: PackagePlus,
    children: [
      { label: '(i) Add Purchase', route: '/purchases?mode=add', permission: 'purchases.create', available: true },
      {
        label: '(ii) Purchase List',
        route: '/purchases?mode=list',
        permission: 'purchases.view',
        available: true,
        children: [
          { label: 'GRN Statement', route: '/purchases?mode=grn', permission: 'purchases.view', available: true },
          { label: 'Purchase List', route: '/purchases?mode=list', permission: 'purchases.view', available: true },
          { label: 'Add Product', route: '/admin/products?create=1', permission: 'products.create', available: true },
        ],
      },
    ],
  },
  {
    label: '4. Warehouse Transfer',
    icon: Truck,
    children: [
      { label: '(i) Add Warehouse Transfer', route: '/warehouse-transfers?mode=add', permission: 'transfers.create', available: true },
      { label: '(ii) Warehouse Transfer Details', route: '/warehouse-transfers?mode=details', permission: 'transfers.view', available: true },
      {
        label: '(iii) Warehouse Transfer List',
        route: '/warehouse-transfers?mode=list',
        permission: 'transfers.view',
        available: true,
        children: [
          { label: 'GRN Statement', route: '/warehouse-transfers?mode=grn', permission: 'transfers.view', available: true },
          { label: 'Transfer List', route: '/warehouse-transfers?mode=list', permission: 'transfers.view', available: true },
        ],
      },
    ],
  },
  {
    label: '5. Sales Return',
    icon: Undo2,
    children: [
      { label: '(i) Add Sales Return', route: '/sales-returns?mode=add', permission: 'returns.create', available: true },
      { label: '(ii) Sales Return List', route: '/sales-returns?mode=list', permission: 'returns.view', available: true },
    ],
  },
  {
    label: '6. Reporting',
    icon: ChartNoAxesCombined,
    children: [
      { label: '(i) Warehouse Transfer Statement', route: '/reports/warehouse-transfers', permission: 'reports.transfer_statement.view', available: true },
      { label: '(ii) Customer Ledger Statement', route: '/reports/customer-ledger', permission: 'reports.customer_ledger.view', available: true },
      { label: '(iii) Stock Statement', route: '/reports/stock-statement', permission: 'reports.stock_statement.view', available: true },
      { label: '(iv) Stock Valuation', route: '/reports/stock-valuation', permission: 'reports.stock_valuation.view', available: true },
      { label: '(v) Sales Statement', route: '/reports/sales-statement', permission: 'reports.sales_statement.view', available: true },
      { label: '(vi) Product Wise Sales Statement', route: '/reports/product-wise-sales', permission: 'reports.product_sales.view', available: true },
      { label: '(vii) Profit Statement', route: '/reports/profit-statement', permission: 'reports.profit_statement.view', available: true },
      { label: '(viii) Customer Dues Statement', route: '/reports/customer-dues', permission: 'reports.customer_dues.view', available: true },
      { label: '(ix) Courier Dues Statement', route: '/reports/courier-dues', permission: 'reports.courier_dues.view', available: true },
      { label: '(x) Purchase Statement', route: '/reports/purchase-statement', permission: 'reports.purchase_statement.view', available: true },
    ],
  },
  {
    label: '7. Admin Setup',
    icon: Settings2,
    children: [
      { label: '(i) Add Product', route: '/admin/products?create=1', permission: 'products.create', available: true },
      { label: '(ii) Product List', route: '/admin/products', permission: 'products.view', available: true },
      { label: '(iii) Add Customer', route: '/admin/customers?create=1', permission: 'customers.create', available: true },
      { label: '(iv) Customer List', route: '/admin/customers', permission: 'customers.view', available: true },
      { label: 'Product Categories', route: '/admin/categories', permission: 'categories.view', available: true },
      { label: 'Product Subcategories', route: '/admin/sub-categories', permission: 'sub_categories.view', available: true },
      { label: 'Units', route: '/admin/units', permission: 'units.view', available: true },
      { label: 'Warehouses', route: '/admin/warehouses', permission: 'warehouses.view', available: true },
      { label: 'Suppliers', route: '/admin/suppliers', permission: 'suppliers.view', available: true },
      { label: 'Couriers', route: '/admin/couriers', permission: 'couriers.view', available: true },
      { label: 'Payment Methods', route: '/admin/payment-methods', permission: 'payment_methods.view', available: true },
      { label: 'Expense Categories', route: '/admin/expense-categories', permission: 'expense_categories.view', available: true },
      { label: 'Courier Categories', route: '/admin/courier-categories', permission: 'courier_categories.view', available: true },
      { label: 'User Accounts', route: '/admin/users', permission: 'users.view', available: true },
      { label: 'Roles & Permissions', route: '/admin/roles', permission: 'roles.view', available: true },
      { label: 'Company Profile', route: '/admin/settings/company', permission: 'company_profile.view', available: true },
      { label: 'Invoice Configuration', route: '/admin/settings/invoice', permission: 'invoice_config.view', available: true },
      { label: 'Numbering Configuration', route: '/admin/settings/numbering', permission: 'numbering.view', available: true },
      { label: 'Tax / VAT Configuration', route: '/admin/settings/tax', permission: 'tax.view', available: true },
    ],
  },
]

export const menuIcons = {
  BadgeDollarSign,
  Banknote,
  Boxes,
  ClipboardList,
  FileClock,
  FilePlus2,
  FileText,
  Package,
  PackageCheck,
  PackageMinus,
  Store,
  Warehouse,
}
