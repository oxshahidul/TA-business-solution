import client from './client'

export const purchasesApi = {
  list: (params) => client.get('/purchases', { params }),
  grn: (params) => client.get('/purchases/grn', { params }),
  show: (id) => client.get(`/purchases/${id}`),
  create: (payload) => client.post('/purchases', payload),
  pay: (id, payload) => client.post(`/purchases/${id}/pay`, payload),
  reverse: (id) => client.post(`/purchases/${id}/reverse`),
}
