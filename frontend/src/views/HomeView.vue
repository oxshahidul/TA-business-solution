<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { Boxes, LockKeyhole } from '@lucide/vue'
import { useAuthStore } from '../stores/auth'
import BaseAlert from '../components/ui/BaseAlert.vue'
import BaseButton from '../components/ui/BaseButton.vue'
import BaseInput from '../components/ui/BaseInput.vue'

const auth = useAuthStore()
const router = useRouter()
const email = ref('admin@inventory.test')
const password = ref('ChangeMe123!')
const error = ref('')

async function submit() {
  error.value = ''
  try {
    await auth.login({ email: email.value, password: password.value })
    if (auth.tenants.length === 1 && !auth.activeTenant) {
      await auth.selectTenant(auth.tenants[0].id)
    }
    await auth.fetchMe()
    await router.push({ name: 'dashboard' })
  } catch (e) {
    error.value = e.message || 'Login failed. Please try again.'
  }
}
</script>

<template>
  <main class="grid min-h-screen place-items-center bg-gradient-to-br from-primary-950 via-primary-900 to-primary-700 px-4">
    <div class="w-full max-w-md">
      <div class="mb-6 flex items-center justify-center gap-3 text-white">
        <span class="grid h-10 w-10 place-items-center rounded-xl bg-white/15 backdrop-blur">
          <Boxes :size="22" />
        </span>
        <div class="text-left">
          <p class="text-lg font-semibold leading-tight">Inventory SaaS</p>
          <p class="text-xs text-white/70">Multi-tenant business suite</p>
        </div>
      </div>

      <form class="card-surface space-y-4 p-7" @submit.prevent="submit">
        <div>
          <h1 class="text-lg font-semibold text-ink-900">Sign in to your account</h1>
          <p class="mt-1 text-xs text-ink-500">Use your company or platform credentials.</p>
        </div>

        <BaseAlert v-if="error" tone="danger">{{ error }}</BaseAlert>

        <BaseInput v-model="email" label="Email address" type="email" required placeholder="you@company.com" />
        <BaseInput v-model="password" label="Password" type="password" required placeholder="••••••••" />

        <BaseButton type="submit" size="lg" block :loading="auth.loading">
          <LockKeyhole :size="16" /> Sign in
        </BaseButton>

        <p class="text-center text-[11px] text-ink-400">Phase 2 preview · Design system and dashboard</p>
      </form>
    </div>
  </main>
</template>
