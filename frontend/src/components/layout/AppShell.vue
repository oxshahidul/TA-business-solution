<script setup>
import { onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppSidebar from './AppSidebar.vue'
import AppTopbar from './AppTopbar.vue'
import { useAuthStore } from '../../stores/auth'
import { useUiStore } from '../../stores/ui'

const auth = useAuthStore()
const ui = useUiStore()
const route = useRoute()
const router = useRouter()

watch(() => route.fullPath, () => { ui.sidebarOpen = false })

onMounted(async () => {
  if (auth.user) return
  try {
    await auth.fetchMe()
    if (!auth.activeTenant && auth.tenants.length === 1) {
      await auth.selectTenant(auth.tenants[0].id)
    }
  } catch {
    router.push('/')
  }
})
</script>

<template>
  <div class="flex h-screen overflow-hidden bg-ink-50">
    <div class="hidden shrink-0 lg:block"><AppSidebar /></div>

    <div v-if="ui.sidebarOpen" class="fixed inset-0 z-40 lg:hidden">
      <div class="absolute inset-0 bg-ink-900/40" @click="ui.sidebarOpen = false" />
      <div class="relative h-full w-64"><AppSidebar /></div>
    </div>

    <div class="flex min-w-0 flex-1 flex-col">
      <AppTopbar
        @toggle-sidebar="ui.toggleSidebar()"
        @tenant-changed="ui.bumpTenant()"
      />
      <main class="flex-1 overflow-y-auto">
        <div class="mx-auto max-w-[1500px] px-4 py-5 sm:px-6">
          <slot />
        </div>
      </main>
    </div>
  </div>
</template>
