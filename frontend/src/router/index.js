import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      name: 'login',
      component: () => import('../views/HomeView.vue'),
      meta: { title: 'Sign in' },
    },
    {
      path: '/dashboard',
      name: 'dashboard',
      component: () => import('../views/DashboardView.vue'),
      meta: { title: 'Dashboard', requiresAuth: true },
    },
    {
      path: '/sales',
      name: 'sales',
      component: () => import('../views/sales/SalesView.vue'),
      props: (route) => ({ mode: route.query.mode || 'list' }),
      meta: { title: 'Sales', requiresAuth: true },
    },
    {
      path: '/due-collections/customer',
      name: 'due-collections-customer',
      component: () => import('../views/collections/CustomerDueCollectionsView.vue'),
      props: (route) => ({ mode: route.query.mode || 'list' }),
      meta: { title: 'Customer Due Collection', requiresAuth: true },
    },
    {
      path: '/due-collections/courier',
      name: 'due-collections-courier',
      component: () => import('../views/collections/CourierDueCollectionsView.vue'),
      props: (route) => ({ mode: route.query.mode || 'list' }),
      meta: { title: 'Courier Due Collection', requiresAuth: true },
    },
    {
      path: '/sales-returns',
      name: 'sales-returns',
      component: () => import('../views/returns/SalesReturnsView.vue'),
      props: (route) => ({ mode: route.query.mode || 'list' }),
      meta: { title: 'Sales Return', requiresAuth: true },
    },
    {
      path: '/purchases',
      name: 'purchases',
      component: () => import('../views/purchases/PurchasesView.vue'),
      props: (route) => ({ mode: route.query.mode || 'list' }),
      meta: { title: 'Purchase', requiresAuth: true },
    },
    {
      path: '/warehouse-transfers',
      name: 'warehouse-transfers',
      component: () => import('../views/inventory/WarehouseTransfersView.vue'),
      props: (route) => ({ mode: route.query.mode || 'list' }),
      meta: { title: 'Warehouse Transfer', requiresAuth: true },
    },
    {
      path: '/reports/:type',
      name: 'reports',
      component: () => import('../views/reports/ReportsView.vue'),
      props: true,
      meta: { title: 'Reports', requiresAuth: true },
    },
    {
      path: '/admin/products',
      name: 'admin-products',
      component: () => import('../views/admin/ProductsView.vue'),
      meta: { title: 'Products', requiresAuth: true },
    },
    {
      path: '/admin/customers',
      name: 'admin-customers',
      component: () => import('../views/admin/AdminResourceView.vue'),
      props: { resource: 'customers' },
      meta: { title: 'Customers', requiresAuth: true },
    },
    ...['categories', 'sub-categories', 'units', 'warehouses', 'suppliers', 'couriers', 'payment-methods', 'expense-categories', 'courier-categories'].map((resource) => ({
      path: `/admin/${resource}`,
      name: `admin-${resource}`,
      component: () => import('../views/admin/AdminResourceView.vue'),
      props: { resource },
      meta: { title: 'Admin Setup', requiresAuth: true },
    })),
    {
      path: '/admin/users',
      name: 'admin-users',
      component: () => import('../views/admin/UsersView.vue'),
      meta: { title: 'Users', requiresAuth: true },
    },
    {
      path: '/admin/roles',
      name: 'admin-roles',
      component: () => import('../views/admin/RolesView.vue'),
      meta: { title: 'Roles', requiresAuth: true },
    },
    {
      path: '/admin/settings/:section',
      name: 'admin-settings',
      component: () => import('../views/admin/SettingsView.vue'),
      props: true,
      meta: { title: 'Configuration', requiresAuth: true },
    },
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  if (to.meta.requiresAuth && !auth.isAuthenticated) return { name: 'login' }
  if (to.name === 'login' && auth.isAuthenticated) return { name: 'dashboard' }
})

export default router
