import client from './client'

export const salesReturnsApi = {
  list: (params) => client.get('/sales-returns', { params }),
  show: (id) => client.get(`/sales-returns/${id}`),
  create: (payload) => client.post('/sales-returns', payload),
  reverse: (id) => client.post(`/sales-returns/${id}/reverse`),
}
