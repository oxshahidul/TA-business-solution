const statusColumn = { key: 'is_active', label: 'Status', align: 'center' }

export const resources = {
  customers: {
    title: 'Customers',
    permission: 'customers',
    columns: [
      { key: 'code', label: 'Code', sortable: true },
      { key: 'name', label: 'Customer', sortable: true },
      { key: 'mobile', label: 'Mobile' },
      { key: 'email', label: 'Email' },
      { key: 'current_balance', label: 'Due' },
      statusColumn,
    ],
    fields: [
      { key: 'name', label: 'Customer name', required: true },
      { key: 'mobile', label: 'Mobile number' },
      { key: 'email', label: 'Email', type: 'email' },
      { key: 'address', label: 'Address', type: 'textarea' },
      { key: 'opening_balance', label: 'Opening balance', type: 'number', hint: 'Posted to the customer ledger and journal at creation.' },
      { key: 'credit_limit', label: 'Credit limit', type: 'number' },
      { key: 'remarks', label: 'Remarks', type: 'textarea' },
    ],
  },
  categories: {
    title: 'Product Categories',
    permission: 'categories',
    columns: [
      { key: 'code', label: 'Code', sortable: true },
      { key: 'name', label: 'Name', sortable: true },
      statusColumn,
    ],
    fields: [
      { key: 'name', label: 'Category name', required: true },
      { key: 'description', label: 'Description', type: 'textarea' },
    ],
  },
  'sub-categories': {
    title: 'Product Subcategories',
    permission: 'sub_categories',
    columns: [
      { key: 'code', label: 'Code' },
      { key: 'name', label: 'Subcategory', sortable: true },
      { key: 'category_id', label: 'Category' },
      statusColumn,
    ],
    fields: [
      { key: 'name', label: 'Subcategory name', required: true },
      { key: 'category_id', label: 'Category', type: 'select', source: 'categories', required: true },
      { key: 'description', label: 'Description', type: 'textarea' },
    ],
    sources: ['categories'],
  },
  units: {
    title: 'Units',
    permission: 'units',
    columns: [
      { key: 'code', label: 'Code' },
      { key: 'name', label: 'Unit', sortable: true },
      { key: 'conversion_factor', label: 'Conversion' },
      statusColumn,
    ],
    fields: [
      { key: 'name', label: 'Unit name', required: true },
      { key: 'base_unit_id', label: 'Base unit', type: 'select', source: 'units' },
      { key: 'conversion_factor', label: 'Conversion factor', type: 'number', default: 1 },
    ],
    sources: ['units'],
  },
  warehouses: {
    title: 'Warehouses',
    permission: 'warehouses',
    columns: [
      { key: 'code', label: 'Code' },
      { key: 'name', label: 'Warehouse', sortable: true },
      { key: 'phone', label: 'Phone' },
      statusColumn,
    ],
    fields: [
      { key: 'name', label: 'Warehouse name', required: true },
      { key: 'address', label: 'Address', type: 'textarea' },
      { key: 'phone', label: 'Phone' },
      { key: 'is_default', label: 'Default warehouse', type: 'checkbox' },
    ],
  },
  suppliers: {
    title: 'Suppliers',
    permission: 'suppliers',
    columns: [
      { key: 'code', label: 'Code' },
      { key: 'name', label: 'Supplier', sortable: true },
      { key: 'mobile', label: 'Mobile' },
      { key: 'current_balance', label: 'Payable' },
      statusColumn,
    ],
    fields: [
      { key: 'name', label: 'Supplier name', required: true },
      { key: 'mobile', label: 'Mobile' },
      { key: 'email', label: 'Email', type: 'email' },
      { key: 'address', label: 'Address', type: 'textarea' },
      { key: 'opening_balance', label: 'Opening payable', type: 'number', hint: 'Posted to the supplier ledger and journal.' },
    ],
  },
  couriers: {
    title: 'Couriers',
    permission: 'couriers',
    columns: [
      { key: 'code', label: 'Code' },
      { key: 'name', label: 'Courier', sortable: true },
      { key: 'mobile', label: 'Mobile' },
      { key: 'current_balance', label: 'Receivable' },
      statusColumn,
    ],
    fields: [
      { key: 'name', label: 'Courier name', required: true },
      { key: 'mobile', label: 'Mobile' },
      { key: 'email', label: 'Email', type: 'email' },
      { key: 'address', label: 'Address', type: 'textarea' },
      { key: 'opening_balance', label: 'Opening receivable', type: 'number', hint: 'Posted to the courier ledger and journal.' },
    ],
  },
  'payment-methods': {
    title: 'Payment Methods',
    permission: 'payment_methods',
    columns: [
      { key: 'code', label: 'Code' },
      { key: 'name', label: 'Method', sortable: true },
      { key: 'type', label: 'Type' },
      statusColumn,
    ],
    fields: [
      { key: 'name', label: 'Method name', required: true },
      {
        key: 'type', label: 'Type', type: 'select', required: true,
        options: [
          { value: 'cash', label: 'Cash' },
          { value: 'bank', label: 'Bank' },
          { value: 'mobile', label: 'Mobile Banking' },
          { value: 'other', label: 'Other' },
        ],
      },
      { key: 'account_reference', label: 'Account reference' },
    ],
  },
  'expense-categories': {
    title: 'Expense Categories',
    permission: 'expense_categories',
    columns: [
      { key: 'code', label: 'Code' },
      { key: 'name', label: 'Category', sortable: true },
      statusColumn,
    ],
    fields: [
      { key: 'name', label: 'Category name', required: true },
      { key: 'description', label: 'Description', type: 'textarea' },
    ],
  },
  'courier-categories': {
    title: 'Courier Categories',
    permission: 'courier_categories',
    columns: [
      { key: 'code', label: 'Code' },
      { key: 'name', label: 'Category', sortable: true },
      statusColumn,
    ],
    fields: [
      { key: 'name', label: 'Category name', required: true },
      { key: 'description', label: 'Description', type: 'textarea' },
    ],
  },
}

export const sourceLabels = {
  categories: 'Categories',
  units: 'Units',
  warehouses: 'Warehouses',
  customers: 'Customers',
  suppliers: 'Suppliers',
  couriers: 'Couriers',
}
