import client from './client'

const multipart = (payload) => payload instanceof FormData
  ? { headers: { 'Content-Type': 'multipart/form-data' } }
  : {}

export const adminApi = {
  list: (resource, params = {}) => client.get(`/admin/${resource}`, { params }),
  get: (resource, id) => client.get(`/admin/${resource}/${id}`),
  create: (resource, payload) => client.post(`/admin/${resource}`, payload, multipart(payload)),
  update: (resource, id, payload) => client.put(`/admin/${resource}/${id}`, payload, multipart(payload)),
  deactivate: (resource, id) => client.delete(`/admin/${resource}/${id}`),

  users: (params) => client.get('/admin/users', { params }),
  createUser: (payload) => client.post('/admin/users', payload),
  updateUser: (id, payload) => client.put(`/admin/users/${id}`, payload),
  deactivateUser: (id) => client.delete(`/admin/users/${id}`),

  roles: () => client.get('/admin/roles'),
  permissions: () => client.get('/admin/permissions'),
  createRole: (payload) => client.post('/admin/roles', payload),
  updateRole: (id, payload) => client.put(`/admin/roles/${id}`, payload),

  setting: (key) => client.get(`/admin/settings/${key}`),
  saveSetting: (key, payload) => client.put(`/admin/settings/${key}`, payload),
}
