import client from './client'

export const authApi = {
  login: (payload) => client.post('/auth/login', payload),
  me: () => client.get('/auth/me'),
  logout: () => client.post('/auth/logout'),
  tenants: () => client.get('/tenants'),
  selectTenant: (tenantId) => client.post('/tenant/select', { tenant_id: tenantId }),
  currentTenant: () => client.get('/tenant/current'),
}
