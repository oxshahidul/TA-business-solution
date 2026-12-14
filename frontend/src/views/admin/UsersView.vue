<script setup>
import { computed, onMounted, ref } from 'vue'
import { Pencil, Plus, Power } from '@lucide/vue'
import { adminApi } from '../../api/admin'
import { useAuthStore } from '../../stores/auth'
import { useUiStore } from '../../stores/ui'
import AppShell from '../../components/layout/AppShell.vue'
import BaseAlert from '../../components/ui/BaseAlert.vue'
import BaseBadge from '../../components/ui/BaseBadge.vue'
import BaseButton from '../../components/ui/BaseButton.vue'
import BaseDrawer from '../../components/ui/BaseDrawer.vue'
import BaseInput from '../../components/ui/BaseInput.vue'
import BaseSelect from '../../components/ui/BaseSelect.vue'
import BaseTable from '../../components/ui/BaseTable.vue'
import ConfirmDialog from '../../components/ui/ConfirmDialog.vue'

const auth = useAuthStore()
const ui = useUiStore()
const rows = ref([])
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const drawer = ref(false)
const editing = ref(null)
const form = ref({})
const errors = ref({})
const pending = ref(null)

const columns = [
  { key: 'name', label: 'Name', sortable: true },
  { key: 'email', label: 'Email', sortable: true },
  { key: 'roles', label: 'Role' },
  { key: 'status', label: 'Status', align: 'center' },
]
const roleOptions = [
  { value: 'company_admin', label: 'Company Admin' },
  { value: 'company_staff', label: 'Company Staff' },
]
const canCreate = computed(() => auth.can('users.create'))
const canEdit = computed(() => auth.can('users.edit'))
const canDelete = computed(() => auth.can('users.delete'))

async function load() {
  loading.value = true
  try {
    const { data } = await adminApi.users({ per_page: 50 })
    rows.value = data.data.data.map((row) => ({ ...row, roles: row.roles.join(', ') || '—' }))
  } catch (e) {
    error.value = e.message || 'Unable to load users.'
  } finally {
    loading.value = false
  }
}

function openCreate() { editing.value = null; form.value = { role: 'company_staff' }; errors.value = {}; drawer.value = true }
function openEdit(row) { editing.value = row; form.value = { ...row, password: '' }; errors.value = {}; drawer.value = true }

async function save() {
  saving.value = true
  errors.value = {}
  try {
    const payload = { ...form.value }
    delete payload.id; delete payload.status; delete payload.roles
    if (editing.value) {
      if (!payload.password) delete payload.password
      await adminApi.updateUser(editing.value.id, payload)
    } else {
      await adminApi.createUser(payload)
    }
    drawer.value = false
    await load()
  } catch (e) {
    errors.value = e.errors ?? {}
    if (!Object.keys(errors.value).length) error.value = e.message || 'Unable to save user.'
  } finally {
    saving.value = false
  }
}

async function deactivate() {
  await adminApi.deactivateUser(pending.value.id)
  pending.value = null
  await load()
}

onMounted(load)
</script>

<template>
  <AppShell>
    <div class="space-y-4">
      <div class="flex items-center justify-between gap-3">
        <div>
          <h1 class="text-xl font-semibold tracking-tight text-ink-900">User Accounts</h1>
          <p class="mt-1 text-xs text-ink-500">Users belong only to the selected company.</p>
        </div>
        <BaseButton v-if="canCreate" @click="openCreate"><Plus :size="15" /> Add User</BaseButton>
      </div>

      <BaseAlert v-if="error" tone="danger" dismissible>{{ error }}</BaseAlert>

      <BaseTable :columns="columns" :rows="rows" :loading="loading" :searchable="false">
        <template #cell-status="{ value }"><BaseBadge :tone="value === 'active' ? 'success' : 'neutral'" dot>{{ value }}</BaseBadge></template>
        <template #actions="{ row }">
          <div class="inline-flex gap-1">
            <BaseButton v-if="canEdit" variant="ghost" size="sm" @click="openEdit(row)"><Pencil :size="14" /> Edit</BaseButton>
            <BaseButton v-if="canDelete && row.status === 'active'" variant="ghost" size="sm" @click="pending = row"><Power :size="14" /> Deactivate</BaseButton>
          </div>
        </template>
      </BaseTable>

      <BaseDrawer v-model="drawer" :title="editing ? 'Edit User' : 'Add User'">
        <div class="space-y-4">
          <BaseInput v-model="form.name" label="Full name" required :error="errors.name" />
          <BaseInput v-model="form.email" label="Email" type="email" required :error="errors.email" />
          <BaseInput v-model="form.password" :label="editing ? 'New password (optional)' : 'Password'" type="password" :required="!editing" :error="errors.password" />
          <BaseSelect v-model="form.role" :options="roleOptions" label="Role" required :error="errors.role" />
        </div>
        <template #footer>
          <div class="flex justify-end gap-2">
            <BaseButton variant="secondary" @click="drawer = false">Cancel</BaseButton>
            <BaseButton :loading="saving" @click="save">Save</BaseButton>
          </div>
        </template>
      </BaseDrawer>

      <ConfirmDialog
        :model-value="Boolean(pending)"
        title="Deactivate user?"
        :message="`${pending?.name ?? 'This user'} will lose access immediately.`"
        confirm-label="Deactivate"
        @update:model-value="pending = null"
        @confirm="deactivate"
      />
    </div>
  </AppShell>
</template>
