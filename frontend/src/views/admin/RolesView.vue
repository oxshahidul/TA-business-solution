<script setup>
import { computed, onMounted, ref } from 'vue'
import { Pencil, Plus, ShieldCheck } from '@lucide/vue'
import { adminApi } from '../../api/admin'
import { useAuthStore } from '../../stores/auth'
import { useUiStore } from '../../stores/ui'
import AppShell from '../../components/layout/AppShell.vue'
import BaseAlert from '../../components/ui/BaseAlert.vue'
import BaseBadge from '../../components/ui/BaseBadge.vue'
import BaseButton from '../../components/ui/BaseButton.vue'
import BaseCard from '../../components/ui/BaseCard.vue'
import BaseDrawer from '../../components/ui/BaseDrawer.vue'
import BaseInput from '../../components/ui/BaseInput.vue'
import BaseTable from '../../components/ui/BaseTable.vue'

const auth = useAuthStore()
const ui = useUiStore()
const roles = ref([])
const groups = ref([])
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const drawer = ref(false)
const editing = ref(null)
const form = ref({ name: '', description: '', permissions: [] })

const columns = [
  { key: 'name', label: 'Role', sortable: true },
  { key: 'description', label: 'Description' },
  { key: 'system', label: 'Type' },
  { key: 'count', label: 'Permissions', align: 'right' },
]
const canManage = computed(() => auth.can('roles.manage'))

async function load() {
  loading.value = true
  try {
    const [roleData, permissionData] = await Promise.all([adminApi.roles(), adminApi.permissions()])
    roles.value = roleData.data.data.map((role) => ({
      ...role,
      system: role.is_system ? 'System' : 'Custom',
      count: role.permissions.length,
    }))
    groups.value = permissionData.data.data
  } catch (e) {
    error.value = e.message || 'Unable to load roles.'
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editing.value = null
  form.value = { name: '', description: '', permissions: [] }
  drawer.value = true
}

function openEdit(row) {
  editing.value = row
  form.value = { name: row.name, description: row.description ?? '', permissions: [...row.permissions] }
  drawer.value = true
}

function toggle(permission) {
  const index = form.value.permissions.indexOf(permission)
  if (index >= 0) form.value.permissions.splice(index, 1)
  else form.value.permissions.push(permission)
}

async function save() {
  saving.value = true
  error.value = ''
  try {
    if (editing.value) await adminApi.updateRole(editing.value.id, form.value)
    else await adminApi.createRole(form.value)
    drawer.value = false
    await load()
  } catch (e) {
    error.value = e.errors ? Object.values(e.errors).flat().join(' ') : (e.message || 'Unable to save role.')
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>

<template>
  <AppShell>
    <div class="space-y-4">
      <div class="flex items-center justify-between gap-3">
        <div>
          <h1 class="text-xl font-semibold tracking-tight text-ink-900">Roles & Permissions</h1>
          <p class="mt-1 text-xs text-ink-500">System roles are shared; custom roles are scoped to this company.</p>
        </div>
        <BaseButton v-if="canManage" @click="openCreate"><Plus :size="15" /> New Role</BaseButton>
      </div>

      <BaseAlert v-if="error" tone="danger" dismissible>{{ error }}</BaseAlert>

      <BaseTable :columns="columns" :rows="roles" :loading="loading" :searchable="false">
        <template #cell-system="{ value }"><BaseBadge :tone="value === 'System' ? 'primary' : 'neutral'">{{ value }}</BaseBadge></template>
        <template #actions="{ row }">
          <BaseButton v-if="canManage" variant="ghost" size="sm" @click="openEdit(row)"><Pencil :size="14" /> Edit</BaseButton>
        </template>
      </BaseTable>

      <BaseCard title="Permission catalogue" subtitle="Grouped by business module">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          <div v-for="group in groups" :key="group.module" class="rounded-lg border border-ink-100 bg-ink-50/50 p-3">
            <p class="mb-2 text-xs font-semibold capitalize text-ink-700">{{ group.module.replaceAll('_', ' ') }}</p>
            <div class="flex flex-wrap gap-1">
              <BaseBadge v-for="permission in group.items" :key="permission" tone="neutral" class="text-[10px]">{{ permission }}</BaseBadge>
            </div>
          </div>
        </div>
      </BaseCard>

      <BaseDrawer v-model="drawer" :title="editing ? `Edit ${editing.name}` : 'New Role'" width="w-[520px]">
        <div class="space-y-4">
          <BaseInput v-model="form.name" label="Role name" required :disabled="Boolean(editing?.is_system)" />
          <BaseInput v-model="form.description" label="Description" />
          <div>
            <p class="mb-2 text-xs font-medium text-ink-700">Permissions ({{ form.permissions.length }} selected)</p>
            <div class="max-h-80 space-y-3 overflow-y-auto rounded-lg border border-ink-200 p-3">
              <div v-for="group in groups" :key="group.module">
                <p class="mb-1 text-[11px] font-semibold capitalize text-ink-500">{{ group.module.replaceAll('_', ' ') }}</p>
                <label v-for="permission in group.items" :key="permission" class="flex items-center gap-2 py-0.5 text-xs text-ink-700">
                  <input type="checkbox" class="h-3.5 w-3.5 rounded border-ink-300 text-primary-600" :checked="form.permissions.includes(permission)" @change="toggle(permission)" />
                  {{ permission }}
                </label>
              </div>
            </div>
          </div>
          <p v-if="editing?.is_system" class="text-xs text-amber-600">System roles can have their permissions adjusted, but cannot be renamed.</p>
        </div>
        <template #footer>
          <div class="flex justify-end gap-2">
            <BaseButton variant="secondary" @click="drawer = false">Cancel</BaseButton>
            <BaseButton :loading="saving" @click="save"><ShieldCheck :size="15" /> Save role</BaseButton>
          </div>
        </template>
      </BaseDrawer>
    </div>
  </AppShell>
</template>
