<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Building2, ChevronDown, LogOut, Menu as MenuIcon, UserCircle2 } from '@lucide/vue'
import { useAuthStore } from '../../stores/auth'
import BaseDropdown from '../ui/BaseDropdown.vue'

const emit = defineEmits(['toggle-sidebar', 'tenant-changed'])
const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const breadcrumbs = computed(() => route.matched.map((record) => record.meta?.title).filter(Boolean))
const tenantItems = computed(() => auth.tenants.map((tenant) => ({ label: tenant.name, id: tenant.id })))
const userItems = [
  { label: 'Account settings', icon: UserCircle2 },
  { label: 'Sign out', icon: LogOut, danger: true, action: 'logout' },
]

async function selectTenant(item) {
  if (item.id === auth.activeTenant?.id) return
  await auth.selectTenant(item.id)
  emit('tenant-changed')
}

function onUserAction(item) {
  if (item.action === 'logout') {
    auth.logout().then(() => router.push('/'))
  }
}
</script>

<template>
  <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-ink-200 bg-white/95 px-4 backdrop-blur">
    <div class="flex items-center gap-3">
      <button type="button" class="rounded-lg p-2 text-ink-500 hover:bg-ink-100 lg:hidden" @click="emit('toggle-sidebar')">
        <MenuIcon :size="19" />
      </button>
      <div class="hidden items-center gap-2 text-sm text-ink-600 sm:flex">
        <span>Home</span>
        <span v-for="crumb in breadcrumbs" :key="crumb" class="flex items-center gap-2">
          <span>/</span><span class="font-medium text-ink-700">{{ crumb }}</span>
        </span>
      </div>
    </div>

    <div class="flex items-center gap-3">
      <span v-if="auth.activeTenant?.name" class="hidden items-center gap-1.5 rounded-lg bg-ink-100 px-3 py-1.5 text-sm font-medium text-ink-700 sm:inline-flex">
        <Building2 :size="15" class="text-primary-600" />
        <span class="max-w-44 truncate">{{ auth.activeTenant.name }}</span>
      </span>

      <BaseDropdown :items="userItems" @select="onUserAction">
        <template #trigger>
          <span class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-sm font-medium text-ink-800 hover:bg-ink-50">
            <span class="grid h-7 w-7 place-items-center rounded-full bg-primary-100 text-xs font-semibold text-primary-700">
              {{ (auth.user?.name ?? 'U').slice(0, 1).toUpperCase() }}
            </span>
            <span class="hidden max-w-28 truncate sm:block">{{ auth.user?.name ?? 'User' }}</span>
            <span v-if="auth.roles.length" class="hidden rounded bg-primary-50 px-2 py-0.5 text-xs font-medium text-primary-700 md:inline">
              {{ auth.roles[0].replace('company_', '') }}
            </span>
            <ChevronDown :size="13" class="text-ink-400" />
          </span>
        </template>
      </BaseDropdown>
    </div>
  </header>
</template>
