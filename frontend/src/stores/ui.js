import { defineStore } from 'pinia'

export const useUiStore = defineStore('ui', {
  state: () => ({
    tenantVersion: 0,
    sidebarOpen: false,
  }),
  actions: {
    bumpTenant() { this.tenantVersion += 1 },
    toggleSidebar() { this.sidebarOpen = !this.sidebarOpen },
  },
})
