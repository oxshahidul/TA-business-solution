import client from './client'

export const dueCollectionsApi = {
  customerList: (params) => client.get('/due-collections/customer', { params }),
  customerShow: (id) => client.get(`/due-collections/customer/${id}`),
  customerCreate: (payload) => client.post('/due-collections/customer', payload),
  courierList: (params) => client.get('/due-collections/courier', { params }),
  courierShow: (id) => client.get(`/due-collections/courier/${id}`),
  courierCreate: (payload) => client.post('/due-collections/courier', payload),
}
