import axios from 'axios'

const client = axios.create({
  baseURL: '/api/v1',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

client.interceptors.request.use((config) => {
  const token = localStorage.getItem('inventory_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

client.interceptors.response.use(
  (response) => response,
  (error) => {
    const payload = error.response?.data ?? {
      success: false,
      message: error.message || 'Network error',
      code: 'NETWORK_ERROR',
    }
    return Promise.reject(payload)
  },
)

export default client
