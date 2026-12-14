import { defineStore } from 'pinia'
import { authApi } from '../api/auth'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: localStorage.getItem('inventory_token') || null,
    user: null,
    tenants: [],
    permissions: [],
    roles: [],
    activeTenant: null,
    loading: false,
  }),
  getters: {
    isAuthenticated: (state) => Boolean(state.token),
    can: (state) => (permission) => state.permissions.includes(permission),
  },
  actions: {
    applySession(data) {
      if (data.token) {
        this.token = data.token
        localStorage.setItem('inventory_token', data.token)
      }
      this.user = data.user ?? this.user
      this.tenants = data.tenants ?? this.tenants
      this.permissions = data.permissions ?? this.permissions
      this.roles = data.roles ?? this.roles
      this.activeTenant = data.tenant ?? this.activeTenant
    },
    async login(credentials) {
      this.loading = true
      try {
        const { data } = await authApi.login(credentials)
        this.applySession(data.data)
        return data
      } finally {
        this.loading = false
      }
    },
    async selectTenant(tenantId) {
      const { data } = await authApi.selectTenant(tenantId)
      this.applySession(data.data)
    },
    async fetchMe() {
      const { data } = await authApi.me()
      this.applySession(data.data)
    },
    async logout() {
      try {
        await authApi.logout()
      } finally {
        this.token = null
        this.user = null
        this.permissions = []
        this.roles = []
        this.activeTenant = null
        localStorage.removeItem('inventory_token')
      }
    },
  },
})
