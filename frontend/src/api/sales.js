import client from './client'

export const salesApi = {
  list: (params) => client.get('/sales', { params }),
  show: (id) => client.get(`/sales/${id}`),
  create: (payload) => client.post('/sales', payload),
  collectDue: (id, payload) => client.post(`/sales/${id}/collect-due`, payload),
  fullyPaid: (id) => client.post(`/sales/${id}/fully-paid`),
  reverse: (id) => client.post(`/sales/${id}/reverse`),
  invoice: (id) => client.get(`/sales/${id}/invoice`),
}
