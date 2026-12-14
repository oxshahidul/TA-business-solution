import client from './client'

export const dashboardApi = {
  data: (params) => client.get('/dashboard', { params }),
  warehouses: () => client.get('/lookups/warehouses'),
}
