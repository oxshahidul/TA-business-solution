import client from './client'

export const reportsApi = {
  fetch: (type, params) => client.get(`/reports/${type}`, { params }),
}
